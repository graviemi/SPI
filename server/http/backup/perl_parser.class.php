<?php

namespace backup;

class perl_parser
{
	protected static $rules = [
			['|^\h+|',null],
			['|^[({]|','opar'],
			['|^[)}]|','cpar'],
			['|^,|','vir'],
			['|^=>|','assign'],
			['|^"([^"\\\]*(?:\\\"[^"\\\]*)*)"|','str'],
			['|^(\d+)|','int'],
			['|^undef|','undef'],
			['|^([\*:A-Z]+)|','shit']			
		];

	protected $token;

	public function __construct()
	{
		$this->token = new tokenizer(self::$rules);
	}

	protected function _read_assign()
	{
//		echo "read_assign\n";
		if ($this->token->type !== 'str')
			throw new exception('clé attendue',500);
		$key = $this->token->token;
		$this->token->next();
		if ($this->token->type !== 'assign')
			throw new exception('symbole \'=>\' attendu à \'%s\' (%d).',$this->token->head(),$this->token->index());
		$this->token->next();
		if ($this->token->type === 'opar')
			$value = $this->_read_list();
		else
		{
			if ($this->token->type === 'str')
				$value = $this->token->token;
			elseif ($this->token->type === 'int')
				$value = (int)$this->token->token;
			elseif ($this->token->type === 'undef')
				$value = null;
			elseif ($this->token->type === 'shit')
				$value = $this->token->token;
			else
				throw new exception('valeur attendue à \'%s\' (%d).',$this->token->head(),$this->token->index());
			$this->token->next();
		}
//		echo "fin read_assign\n";
		return [$key,$value];
	}

	protected function _read_list()
	{
//		echo "read_list\n";
		$data = [];
		if ($this->token->type !== 'opar')
			throw new exception('ouverture attendue.',500);
		$this->token->next();
		$assign = $this->_read_assign();
		$data[$assign[0]] = $assign[1];
		while ($this->token->type === 'vir')
		{
			$this->token->next();
			$assign = $this->_read_assign();
			$data[$assign[0]] = $assign[1];
		}
		if ($this->token->type !== 'cpar')
			throw new exception('fermeture attendue à \'%s\' (%d)',$this->token->head(),$this->token->index());
		$this->token->next();
//		echo "fin read_list\n";
		return $data;
	}

	public function parse(string $code)
	{
		$data = [];
		$this->token->parse($code);
/*		
		while ($this->token->type !== null)
		{
			$data[] = sprintf('%s : %s',$this->token->type,$this->token->token);
			$this->token->next();
		}*/
		if ($this->token->type === 'opar')
			$data = $this->_read_list();
		elseif ($this->token->type === 'str')
			$data = $this->_read_assign();
//		$data = ['code' => $code];
		return $data;
	}
}
