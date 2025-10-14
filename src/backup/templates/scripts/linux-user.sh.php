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
	local data=$(printf '{"system":"linux","ssh_user":"%s","hostname":"%s","shares":["%s"],"home":"%s"}' $USERNAME $HOSTNAME $XDG_DOCUMENTS_DIR $HOME)
	curl -k -X PUT --cookie "BackupPC_session=<?= $this['session_id'] ?>" --data-raw "$data" https://<?= $this['SERVER_NAME'] ?>/record || error 10 "curl error"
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
echo "<?= $this['end_message'] ?>"
read -s -n1 key
rm $SELF