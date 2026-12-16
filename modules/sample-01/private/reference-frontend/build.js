import fs from 'node:fs';
import path from 'node:path';

const apiUrl = process.env.VITE_API_URL || 'http://127.0.0.1:8100/api';
const distDir = path.resolve('dist');
fs.mkdirSync(distDir, { recursive: true });

const html = `<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><title>Product Catalog</title></head>
<body>
  <div id="app"></div>
  <script>
    const API_URL = ${JSON.stringify(apiUrl)};
    function render() {
      const app = document.getElementById('app');
      const token = localStorage.getItem('token');
      if (location.pathname === '/products' && token) {
        app.innerHTML = '<input data-testid="search-input" /><button data-testid="logout-button">Logout</button><div id="list"></div>';
        document.querySelector('[data-testid="logout-button"]').onclick = () => {
          localStorage.removeItem('token');
          history.pushState({}, '', '/login');
          render();
        };
        fetch(API_URL + '/products', { headers: { Authorization: 'Bearer ' + token } })
          .then(r => r.json())
          .then(res => {
            document.getElementById('list').innerHTML = (res.data || [])
              .map(p => '<article data-testid="product-card">' + p.name + '</article>')
              .join('');
          });
      } else {
        app.innerHTML = '<form id="f"><input data-testid="login-email" /><input data-testid="login-password" type="password" /><button data-testid="login-submit" type="submit">Login</button><p data-testid="login-error"></p></form>';
        document.getElementById('f').onsubmit = async (e) => {
          e.preventDefault();
          const email = document.querySelector('[data-testid="login-email"]').value;
          const password = document.querySelector('[data-testid="login-password"]').value;
          const res = await fetch(API_URL + '/login', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ email, password })
          });
          if (!res.ok) {
            document.querySelector('[data-testid="login-error"]').textContent = 'Invalid credentials';
            return;
          }
          const data = await res.json();
          localStorage.setItem('token', data.token);
          history.pushState({}, '', '/products');
          render();
        };
      }
    }
    window.addEventListener('popstate', render);
    render();
  </script>
</body>
</html>`;

fs.writeFileSync(path.join(distDir, 'index.html'), html, 'utf8');
