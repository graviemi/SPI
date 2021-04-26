#!/bin/bash

FOLDER=$(dirname $0)
if [[ ! -z $SUDO_USER ]]
then
	USERNAME=$SUDO_USER
else
	USERNAME=$USER
fi
HOSTNAME=$(hostname)

. $FOLDER/config.sh
. $FOLDER/library.sh

record $USERNAME $HOSTNAME

sign $USERNAME $HOSTNAME

