#!/bin/bash

##############################################
# server install
##############################################

FOLDER=$(dirname $BASH_SOURCE)

# update and install needed packages
##############################################

apt update -y
apt upgrade -y
apt install -y apache2 php-fpm php-dba php-ldap php-memcached git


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

# apache2 configuration
##############################################

a2enmod ssl proxy_fcgi proxy_wstunnel
systemctl restart apache2.service

# backuppc user rsa keys
##############################################

su - backuppc -c "[[ -f \"$(echo ~)/.ssh/id_rsa\" ]] || ssh-keygen -q -f \"$(echo ~)/.ssh/id_rsa\" -N '' -t rsa -m PEM"

grep -q "StrictHostKeyChecking no" /etc/ssh/ssh_config || echo "StrictHostKeyChecking no" >> /etc/ssh/ssh_config