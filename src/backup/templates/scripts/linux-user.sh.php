#!/bin/bash

function error {
	local code=$1
	local message=$2

	echo $message
	exit $code
}

function pubkey {
	# installation clé publique SSH de BackupPC
	local pubkey=$(curl -s https://<?= $this['SERVER_NAME'] ?>/pubkey)
	[[ -d "$HOME/.ssh" ]] || mkdir -p "$HOME/.ssh"
	[[ -f $HOME/.ssh/authorized_keys ]] \
		&& grep -q "$pubkey" $HOME/.ssh/authorized_keys \
		|| echo "$pubkey" >> $HOME/.ssh/authorized_keys	
}

function record {
	local user=$1
	local host=$2
	local code
	local data=$(printf '{"system":"linux","username":"%s","hostname":"%s","shares":["%s"]}' $USERNAME $HOSTNAME $XDG_DOCUMENTS_DIR)
	curl -k -X PUT --cookie "BackupPC_session=<?= $this['session_id'] ?>" --data-raw "$data" https://<?= $this['SERVER_NAME'] ?>/record || error 10 "curl error"
}

function sign {
	local host="${1,,}"
	local body
	local code

	openssl genrsa -out $FOLDER/key.pem 2048 || error 2 "échec de création de la clé privée utilisateur."

	local CN="<?= $this['X509_ID_PREFIX'] ?>/CN=<?= $this['username'] ?>_${host}"
	openssl req -new -key $FOLDER/key.pem -subj "$CN" -out $FOLDER/csr.pem || error 3 "échec de création de la requête de signature."
	curl -s -S --insecure --cookie "BackupPC_session=<?= $this['session_id'] ?>" -T $FOLDER/csr.pem -o $FOLDER/crt.pem https://<?= $this['SERVER_NAME'] ?>/sign || error 10 "curl error"
	openssl pkcs12 -export -in $FOLDER/crt.pem -inkey $FOLDER/key.pem -out $FOLDER/<?= $this['SERVER_NAME'] ?>.pfx -nodes -passout pass:
	rm $FOLDER/csr.pem $FOLDER/crt.pem $FOLDER/key.pem
}

if [ "$(id -u)" == "0" ]
then
	echo "Ce script ne doit pas être lancé avec des privileges administrateur."
	exit 1
fi

SELF=$(realpath ${BASH_SOURCE[0]})
FOLDER=$(dirname $SELF)
USERNAME=$(id -un)
HOSTNAME=$(hostname)
XDG_DOCUMENTS_DIR="$HOME/Documents"
if [ -f $HOME/.config/user-dirs.dirs ]
then
	. $HOME/.config/user-dirs.dirs
fi
pubkey
record $USERNAME $HOSTNAME
sign $HOSTNAME
rm $SELF