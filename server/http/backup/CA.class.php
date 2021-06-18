<?php

namespace backup;

class CA
{
	public static function sign(string $csr)
	{
		if (! is_readable(conf::get('CA_PATH').'/key.pem'))
			throw new exception('Impossible de lire la clé privée CA \'%s\'',conf::get('CA_PATH').'/key.pem');
		if (($ca_pkey = openssl_pkey_get_private('file://'.conf::get('CA_PATH').'/key.pem',conf::get('CA_KEY_PW'))) === false)
			throw new exception('Impossible de charger la clé privée CA. (%s)',openssl_error_string());
		if (($ca_crt = openssl_x509_read('file://'.conf::get('CA_PATH').'/crt.pem')) === false)
			throw new exception('Impossible de lire le certificat CA. (%s)',openssl_error_string());
		if (($crt = openssl_csr_sign($csr,$ca_crt,$ca_pkey,conf::get('CRT_VALIDITY_DAYS'),['config' => __DIR__.'/openssl.cnf', 'digest_alg' => 'sha256'])) === false)
			throw new exception('Impossible de signer le certificat. (%s)',openssl_error_string());
		if (openssl_x509_export($crt,$pem))
			return $pem;
		throw new exception('Impossible d\'exporter le certificat au format PEM. (%s)',openssl_error_string());
	}
}