#!/bin/bash

echo $1 $2 > $2.command

if eval "$1 > $2.tmp 2> $2.err"
then
	mv $2.tmp "$2"
fi