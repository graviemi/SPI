#!/bin/bash

FOLDER=$(dirname $0)
HOSTNAME=$(hostname)

. $FOLDER/config.sh
. $FOLDER/library.sh

sign $USER $HOSTNAME
