<?php

namespace tools\session;

interface identifier
{
	public function isSet();
	public function get();
	public function touch();
	public function forget();
}
