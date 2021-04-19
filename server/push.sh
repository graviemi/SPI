#!/bin/bash

FOLDER=$(dirname $BASH_SOURCE)

# Chargement des données de configuration
##############################################
eval "$(php $FOLDER/config.sh.php)"

cp $FOLDER/services.php $FOLDER/message.php $FOLDER/host-config-template.php $DOCUMENT_ROOT/
cp $FOLDER/openssl.cnf $FOLDER/config.php $FOLDER/lookup.php $BACKUPPC_CONF_PATH/
chmod 0755 $BACKUPPC_CONF_PATH/lookup.php
chmod 0640 $BACKUPPC_CONF_PATH/config.php
chown root:backuppc $BACKUPPC_CONF_PATH/config.php
