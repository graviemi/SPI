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
	curl -X PUT --cookie "BackupPC_session=<?= $this['session_id'] ?>" --data-raw "$data" https://<?= $this['SERVER_NAME'] ?>/record || error 10 "curl error"
}

function sign {
	local user=$(echo "$1" | tr '[:upper:]' '[:lower:]')
	local host=$(echo "$2" | tr '[:upper:]' '[:lower:]')
	local body
	local code

	openssl genrsa -out $FOLDER/key.pem 2048 || error 2 "échec de création de la clé privée utilisateur."

	local CN="<?= $this['X509_ID_PREFIX'] ?>/CN=${user}_${host}"
	openssl req -new -key $FOLDER/key.pem -subj "$CN" -out $FOLDER/csr.pem || error 3 "échec de création de la requête de signature."
	curl -s -S --cookie "BackupPC_session=<?= $this['session_id'] ?>" -T $FOLDER/csr.pem -o $FOLDER/crt.pem https://<?= $this['SERVER_NAME'] ?>/sign || error 10 "curl error"
	openssl pkcs12 -export -in $HOME/crt.pem -inkey $HOME/key.pem -out $HOME/backup.pfx -nodes -passout pass:toto
	security import $HOME/backup.pfx -P toto
}

FOLDER=$(dirname $0)
USERNAME="${1:-$USER}"
HOSTNAME="${2:-$(hostname)}"
XDG_DOCUMENTS_DIR="$HOME/Documents"
pubkey
record $USERNAME $HOSTNAME
sign $USERNAME $HOSTNAME
