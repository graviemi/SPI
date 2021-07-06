[req]
req_extensions = v3_req
distinguished_name = req_distinguished_name

[req_distinguished_name]

[v3_req]
basicConstraints = CA:TRUE
keyUsage = digitalSignature, keyEncipherment

[ ca ]
default_ca     = backuppc                 # The default ca section

[ backuppc ]
dir            = <?= $this['CA_ROOT'] ?>       # top dir
database       = $dir/index            # index file.
new_certs_dir  = $dir                  # new certs dir

certificate    = <?= $this['CA_ROOT'] ?>/crt.pem  # The CA cert
serial         = $dir/serials  # serial no file
private_key    = <?= $this['CA_ROOT'] ?>/key.pem  # CA private key
#RANDFILE       = $dir/rand             # random number file

default_days   = 3650                   # how long to certify for
default_crl_days= 3650                  # how long before next CRL
default_md     = sha256                # md to use

policy         = policy-match          # default policy
email_in_dn    = no                    # Don't add the email into cert DN

name_opt       = ca_default            # Subject name display option
cert_opt       = ca_default            # Certificate display option
copy_extensions = none                 # Don't copy extensions from request

[ policy-match ]
countryName            = match
stateOrProvinceName    = match
organizationName       = match
organizationalUnitName = supplied
commonName             = supplied
emailAddress           = optional
