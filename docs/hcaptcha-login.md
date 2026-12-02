# hCaptcha en el inicio de sesión

El formulario de acceso usa hCaptcha cuando `HCAPTCHA_SITE_KEY` y
`HCAPTCHA_SECRET_KEY` tienen valores en el `.env` del servidor. Mientras falte
alguna de las claves, sigue disponible la pregunta de seguridad local.

1. Crear una cuenta en [hCaptcha](https://dashboard.hcaptcha.com/) y registrar el dominio real del sistema en **Sites**.
2. Copiar la **sitekey** del sitio y la **secret** de la cuenta. Añadirlas al `.env` fuera de `public/`:

   ```ini
   HCAPTCHA_SITE_KEY="sitekey_del_sitio"
   HCAPTCHA_SECRET_KEY="secret_de_la_cuenta"
   ```

3. Abrir el login en el dominio registrado y comprobar que aparece el widget y que solo permite entrar tras completar el desafío.

La clave secreta nunca debe publicarse en HTML ni en el repositorio. El servidor
envía el token a `https://api.hcaptcha.com/siteverify` antes de verificar las
credenciales. Los intentos fallidos siguen sujetos al limitador de acceso.

hCaptcha no admite `localhost` ni `127.0.0.1` como nombres de sitio para el
widget. Para pruebas locales, usar un nombre de dominio de desarrollo que
resuelva al equipo y registrarlo en hCaptcha.

Referencia: [guía oficial de hCaptcha](https://docs.hcaptcha.com/).
