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
	local data=$(printf '{"system":"macos","username":"%s","hostname":"%s","shares":["%s"],"rsync":"%s"}' $USERNAME $HOSTNAME $XDG_DOCUMENTS_DIR $(which rsync))
	curl -X PUT --cookie "BackupPC_session=<?= $this['session_id'] ?>" --data-raw "$data" https://<?= $this['SERVER_NAME'] ?>/record || error 10 "curl error"
}

function inst_rsync {
	# installation de homebrew
	if which brew &> /dev/null
	then
		echo "HomeBrew already installed."
	elif script="$(curl -fsL https://raw.githubusercontent.com/Homebrew/install/HEAD/install.sh)"
	then
		if (bash -c "$script")
		then
			echo "HomeBrew successfully installed."
		else
			echo "Error installing homebrew. Please contact support."
		fi
	else
		echo "Error installing homebrew. Please contact support."
	fi
	brew install rsync
}

if [ "$(id -u)" == "0" ]
then
	echo "Ce script ne doit pas être lancé avec des privileges administrateur."
	exit 1
fi

FOLDER=$(dirname $0)
USERNAME=$(id -un)
HOSTNAME=$(hostname)
XDG_DOCUMENTS_DIR="$HOME/Documents"
pubkey
inst_rsync
record $USERNAME $HOSTNAME

echo "<?= $this['end_message'] ?>"
read -s -n1 key
rm $0
