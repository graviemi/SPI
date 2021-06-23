#!/bin/bash

COMMAND=$(basename $0)
FOLDER=$(dirname $0)

function usage
{
	echo "
	Usage: $COMMAND linux|macos|win10 <répertoire-destination>
	"
	exit 0
}

function error
{
	local message="$1"
	echo "$message"
	usage
}

[[ $# -eq 2 ]] || usage
[[ "$1" =~ linux|macos|win10 ]] || error "le premier paramètre doit être 'linux', 'macos' ou 'win10'"
[[ -d "$2" ]] || error "le second paramètre doit être le chemin d'un répertoire"

for path in $FOLDER/$1/*
do
	lpath="${path,,}"
	name="$(basename $path)"
	if [[ "${lpath: -4}" == ".php" ]]
	then
		php "$path" > "$2/${name:0:-4}"
	else
		cp -nr "$path" "$2/$name"
	fi
done

eval "$(php $FOLDER/server/config.sh.php)"

export CA_KEY_PW
openssl genrsa -out $2/admin.key.pem 2048
openssl req -new -key $2/admin.key.pem -subj "$X509_ID_PREFIX/CN=admin" -out $2/admin.csr.pem
openssl x509 -req -passin env:CA_KEY_PW -in $2/admin.csr.pem -CA $CA_CRT_PATH -CAkey $CA_KEY_PATH -CAcreateserial -days 3650 -sha256 -out $2/admin.crt.pem
openssl pkcs12 -export -nodes -out $2/admin.p12 -inkey $2/admin.key.pem -in $2/admin.crt.pem -passout pass:
#rm $2/admin.key.pem $2/admin.csr.pem $2/admin.crt.pem
chown -R $SUDO_USER $2

