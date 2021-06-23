#!/bin/bash

##############################################
# server install
##############################################

FOLDER=$(dirname $BASH_SOURCE)

# update and install needed packages
##############################################

apt update -y
apt upgrade -y
apt install -y apache2 php-fpm


# Chargement des données de configuration
##############################################
eval "$(php $FOLDER/config.sh.php)"

# php-fpm configuration
##############################################
cp $FOLDER/php-fpm-pool.conf /etc/php/7.2/fpm/pool.d/backup.conf
systemctl restart php7.2-fpm.service

# configuration backuppc
##############################################

# comment localhost configuration
sed -i '/^localhost/s/^/#/' $BACKUPPC_CONF_PATH/hosts

# backup and restore via rsync
sed -i "/^\\\$Conf{XferMethod}/s/'smb';/'rsync';/" $BACKUPPC_CONF_PATH/config.pl

sed -i "/^\\\$Conf{RsyncClientPath}/s/= [^;]*;/= 'rsync';/" $BACKUPPC_CONF_PATH/config.pl

# resolve nmb name using php script
sed -i "/^\\\$Conf{NmbLookupPath}/s/'/usr/bin/nmblookup';/'$BACKUPPC_CONF_PATH/lookup.php';/" $BACKUPPC_CONF_PATH/config.pl

# apache2 configuration
##############################################

a2enmod proxy_fcgi ssl authnz_ldap
a2disconf backuppc
php $FOLDER/backup.conf.php > /etc/apache2/sites-available/backup.conf
mkdir -p $DOCUMENT_ROOT
cp $FOLDER/services.php $FOLDER/message.php $FOLDER/host-config-template.php $DOCUMENT_ROOT/
cp $FOLDER/openssl.cnf $BACKUPPC_CONF_PATH/
a2ensite backup.conf
systemctl restart apache2.service

# backuppc user rsa keys
##############################################

su - backuppc -c "[[ -f \"$(echo ~)/.ssh/id_rsa\" ]] || ssh-keygen -q -f \"$(echo ~)/.ssh/id_rsa\" -N '' -t rsa -m PEM"

grep -q "StrictHostKeyChecking no" /etc/ssh/ssh_config || echo "StrictHostKeyChecking no" >> /etc/ssh/ssh_config