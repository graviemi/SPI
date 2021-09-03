var BackupPCWebSocket = function () {

	var _ws = null;
	var _url = '';

	function construct(url) {
		_url = url;
	};

	construct.prototype.connect = function() {
		_ws = new WebSocket(`wss://${document.location.hostname}${_url}`);
		_ws.onopen = this.onopen.bind(this);
		_ws.onerror = this.onerror.bind(this);
		_ws.onclose = this.onclose.bind(this);
		_ws.onmessage = this.onmessage.bind(this);
	}

	construct.prototype.state = function() {
		return _ws.readyState;
	}

	construct.prototype.send = function(string) {
		if (_ws.readyState === WebSocket.CONNECTING)
			setTimeout(this.send,1000,string);
		else if (_ws.readyState === WebSocket.OPEN)
		{
			_ws.send(string);
//			console.log(`send:${string}`);
		}
		else
			console.log(`can not send '${string}' websocket connection is closed.`);
	}

	construct.prototype.onopen = function(event) {}

	construct.prototype.onerror = function(event) {
		console.log(`erreur : ${event.data}`);
	}

	construct.prototype.onclose = function(event) {}

	construct.prototype.onmessage = function(event) {}

	return construct;
}
