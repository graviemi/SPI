#!/usr/bin/php
<?php

if (($dbh = dba_open($argv[1],'wd','db4')) === false)
		throw new Exception(sprintf('impossible d\'ouvrir la base : \'%s\'',$argv[1]));

dba_delete($argv[2],$dbh);

dba_close($dbh);
