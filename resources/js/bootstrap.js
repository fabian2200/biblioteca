import axios from 'axios';

// axios envía solo el token CSRF desde la cookie XSRF-TOKEN; este encabezado marca las peticiones como XHR.
axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
