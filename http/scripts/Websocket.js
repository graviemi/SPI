var BackupPCWebSocket = (function () {

	var _ws = null;
	var _url = '';
	var _session_id = null;

	function construct(url,session_id) {
		_url = url;
		_session_id = session_id;
	};

	construct.prototype.connect = function() {
		_ws = new WebSocket(`wss://${document.location.hostname}${_url}`);
		_ws.onopen = this.authenticate.bind(this);
		_ws.onerror = this.onerror.bind(this);
		_ws.onclose = this.onclose.bind(this);
		_ws.onmessage = this.onmessage.bind(this);
	}

	construct.prototype.send = function(string) {
		_ws.send(string);
	}

	construct.prototype.authenticate = function() {
		_ws.send(`session-id:${_session_id}`);
		this.onopen();
	}

	construct.prototype.onopen = function(event) {
		console.log('ouverte');
	}

	construct.prototype.onerror = function(event) {
		console.log(`erreur : ${event.data}`);
	}

	construct.prototype.onclose = function(event) {
		console.log('fermee');
	}

	construct.prototype.onmessage = function(event)
	{
		console.log(`message : ${event.data}`);
	}

	return construct;
}());
