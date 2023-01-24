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
		osascript -e 'display notification "HomeBrew already installed." with title "Backup installation"'
	elif script="$(curl -fsL https://raw.githubusercontent.com/Homebrew/install/HEAD/install.sh)"
	then
		if ! osascript -e 'display dialog "The program will now install HomeBrew.\nThis may take several time.\nPlease do not interrupt the process.\nYou can go on your activities during the process." buttons ("OK") with title "Backup installation" with icon stop giving up after 10' 2> /dev/null
		then
			echo "interrupted by user."
			exit 0
		fi
		echo $result
		if (bash -c "$script")
		then
			osascript -e 'display notification "HomeBrew successfully installed." with title "Backup installation"'
		else
			osascript -e 'display dialog "Error installing homebrew.\nPlease contact support." buttons ("OK") with title "Backup installation" with icon caution'
		fi
	else
		osascript -e 'display dialog "Error downloading homebrew.\nPlease contact support." buttons ("OK") with title "Backup installation" with icon caution'
	fi
	osascript -e 'display notification "The program will now install Rsync.\nThis may take several time.\nPlease do not interrupt the process.\nYou can go on your activities during the process." with title "Backup installation"'
	if brew install rsync
	then
		osascript -e 'display notification "Rsync successfully installed." with title "Backup installation"'
	else
		osascript -e 'display dialog "Error installing RSync.\nPlease contact support." buttons ("OK") with title "Backup installation" with icon caution'
	fi
}

if [ "$(id -u)" == "0" ]
then
	osascript -e 'display dialog "This script must not be executed with administrator privileges." buttons ("OK") with title "Backup installation" with icon caution'
	exit 1
fi

FOLDER=$(dirname $0)
USERNAME=$(id -un)
HOSTNAME=$(hostname)
XDG_DOCUMENTS_DIR="$HOME/Documents"
pubkey
inst_rsync
record $USERNAME $HOSTNAME
osascript -e 'display dialog "Installation completed." buttons ("OK") with title "Backup installation" with icon note'
rm $0
