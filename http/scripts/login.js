
function authenticate() {
	let login = document.getElementById('login');
	let password = document.getElementById('password');
	aja()
		.method('put')
		.url('/login')
		.body({'login':login.value,'password':password.value})
		.on('200',function (result) {
//			console.log(result);
			location.reload();
		})
		.on('403', function (result) {
//			console.log(result);
			let form = document.getElementById('login-form');
			form.classList.remove('no');
			let ow = form.offsetWidth;
			form.classList.add('no');
			login.value = '';
			password.value = '';
		})
		.go();
	return false;
};
