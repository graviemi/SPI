#!/usr/bin/php
<?php

if (($dbh = dba_open($argv[1],'rd','db4')) === false)
		throw new Exception(sprintf('impossible d\'ouvrir la base : \'%s\'',$argv[1]));
$key = dba_firstkey($dbh);

while ($key !== false)
{
	printf("%s : %s\n",$key,dba_fetch($key,$dbh));
	$key = dba_nextkey($dbh);
}
dba_close($dbh);
