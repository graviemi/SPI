function error {
	local code=$1
	local message=$2

	echo $message
	exit $code
}

function record {
	local user=$1
	local host=$2
	local body
	local code

	local pubkey=$(curl -s --cert-type P12 --cert $FOLDER/admin.p12 https://$BACKUP_ADDR/pubkey)
	[[ -f $HOME/.ssh/authorized_keys ]] \
		&& grep -q "$pubkey" $HOME/.ssh/authorized_keys \
		|| echo "$pubkey" >> $HOME/.ssh/authorized_keys

	local response="$(curl -s -S -w "/%{http_code}" --cert-type P12 --cert $FOLDER/admin.p12 https://$BACKUP_ADDR/record:macos_$user@$host)" || error 10 "curl error"
	IFS=/ read body code <<< "$response"
	[[ "$code" -eq "200" ]] || error 1 "$body"
}

function sign {
	local user=$(echo "$1" | tr '[:upper:]' '[:lower:]')
	local host=$(echo "$2" | tr '[:upper:]' '[:lower:]')
	local body
	local code

	openssl genrsa -out $HOME/key.pem 2048 || error 2 "échec de création de la clé privée utilisateur."

	local CN="$PREFIX_X509/CN=${user}_${host}"
	echo $CN
	openssl req -new -key $HOME/key.pem -subj "$CN" -out $HOME/csr.pem || error 3 "échec de création de la requête de signature."
	local code="$(curl -s -S -w "%{http_code}" --cert-type P12 --cert $FOLDER/admin.p12 -T $HOME/csr.pem -o $HOME/crt.pem https://$BACKUP_ADDR/sign)" || error 10 "curl error"
	echo "$code"
	[[ "$code" -eq "200" ]] || error 1 "échec signature"
#	read -p "mot de passe de protection PKCS12" PW
#	export PW
	openssl pkcs12 -export -in $HOME/crt.pem -inkey $HOME/key.pem -out $HOME/backup.pfx -nodes -passout pass:toto
	security import $HOME/backup.pfx -P toto
}
