#!/bin/bash

FOLDER=$(dirname $BASH_SOURCE)

eval "$(php $FOLDER/config.sh.php)"

export CA_KEY_PW

[[ -d "$CA_PATH" ]] && rm -rf "$CA_PATH"
mkdir -p "$CA_PATH"
chmod 0750 "$CA_PATH"
chown root:backuppc "$CA_PATH"

# Génération de la clé privée
openssl genrsa -passout env:CA_KEY_PW -out "$CA_KEY_PATH" 2048
chmod 0640 "$CA_KEY_PATH"
chown root:backuppc "$CA_KEY_PATH"

# Génération de la requête de signature
openssl req -new -key $CA_KEY_PATH -subj $X509_ID_PREFIX -sha256 -out $CA_CSR_PATH

# Creation d'un certificat auto-signé (valable 10 ans)
openssl x509 -req -passin env:CA_KEY_PW -in $CA_CSR_PATH -signkey $CA_KEY_PATH -sha256 -days $CA_VALIDITY_DAYS -out $CA_CRT_PATH
chmod 0644 $CA_CRT_PATH
chown root:root $CA_CRT_PATH

# Suppression requête de signature
rm $CA_CSR_PATH

# Indispensable
touch $CA_PATH/index

# Création de la liste de révocation
php $FOLDER/openssl-ca.cnf.php > $CA_PATH/openssl.cnf
openssl ca -config $CA_PATH/openssl.cnf -gencrl -out $CA_CRL_PATH