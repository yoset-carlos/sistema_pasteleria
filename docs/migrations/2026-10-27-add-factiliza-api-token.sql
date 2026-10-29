-- Ejecutar una sola vez en instalaciones que aún no tengan esta columna.
ALTER TABLE configuracion
    ADD COLUMN factiliza_api_token VARCHAR(500) NULL AFTER sunat_api_secret;
