#!/bin/bash

##############################################
# server install
##############################################

FOLDER=$(dirname $BASH_SOURCE)

# Chargement des données de configuration
##############################################
eval "$(php $FOLDER/config.sh.php)"

export CA_KEY_PW
openssl genrsa -out admin.key.pem 2048
openssl req -new -key admin.key.pem -subj "$X509_ID_PREFIX/CN=admin" -out admin.csr.pem
openssl x509 -req -passin env:CA_KEY_PW -in admin.csr.pem -CA $CA_CRT_PATH -CAkey $CA_KEY_PATH -CAcreateserial -days 3650 -sha256 -out admin.crt.pem
openssl pkcs12 -export -nodes -out admin.p12 -inkey admin.key.pem -in admin.crt.pem -passout pass:
