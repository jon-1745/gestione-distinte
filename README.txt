# Gestionale Distinte Web v1.0 - Manuale di Installazione

## Panoramica
Questa documentazione descrive i passaggi per l'installazione e la configurazione dell'applicazione "Gestionale Distinte" su un ambiente server Microsoft.

---
## Requisiti di Sistema
* **Sistema Operativo**: Windows Server
* **Server Web**: Apache o IIS
* **PHP**: Versione 8.0 o superiore
* **Estensioni PHP Obbligatorie**:
    * **`pdo_sqlsrv`**: Per la connessione a SQL Server.
    * **`gd`**: Per la generazione dei codici a barre.
    * **`openssl`**: Per l'invio di email sicure (SMTP).
* **Database**: Microsoft SQL Server (versione 2017 o superiore).
* **Composer**: Per l'installazione delle dipendenze PHP.

---
## Procedura di Installazione

### 1. Deploy dei File
1.  Decomprimere il file `Gestionale_Distinte_v1.0.zip` nella document root del server web (es. `C:\inetpub\wwwroot\gestionale`).
2.  Assicurarsi che il server web (l'utente IIS/Apache) abbia i permessi di scrittura per la cartella `uploads/`.

### 2. Installazione delle Dipendenze
1.  Aprire un terminale (PowerShell o CMD) e navigare nella root del progetto.
2.  Eseguire Composer per installare le librerie necessarie:
    ```shell
    composer install --no-dev --optimize-autoloader
    ```

### 3. Configurazione del Database
1.  Utilizzando SQL Server Management Studio (SSMS), creare un nuovo database vuoto (es. `gestionale_distinte_db`) e un utente SQL con permessi di lettura/scrittura su di esso.
2.  Eseguire lo script `schema.sql` fornito per creare tutte le tabelle e le impostazioni di base.

### 4. Configurazione dell'Applicazione
L'applicazione è progettata per essere configurata tramite **Variabili d'Ambiente** per la massima sicurezza.

Nel pannello di configurazione del server (IIS, variabili di sistema, ecc.), impostare le seguenti variabili d'ambiente con i valori corretti per il database appena creato:
* `DB_HOST`
* `DB_PORT`
* `DB_NAME`
* `DB_USER`
* `DB_PASS`

*Nota: Il file `db_conn.php` leggerà automaticamente queste variabili. Non è necessario modificarlo in produzione.*

### 5. Configurazione Email
1.  Creare il file `config_email.php` nella root del progetto.
2.  Configurare il file con le credenziali del server SMTP aziendale o di un altro provider, come da esempio:
    ```php
    <?php
    define('SMTP_HOST', 'smtp.aziendale.com');
    define('SMTP_USERNAME', 'utente@aziendale.com');
    define('SMTP_PASSWORD', 'password_smtp');
    // ...etc
    ?>
    ```

### 6. Primo Avvio
1.  Visitare l'URL principale dell'applicazione. Si verrà reindirizzati alla pagina di installazione (`install.php`).
2.  Compilare il modulo per creare il primo account Amministratore.
3.  Una volta creato, si verrà reindirizzati al portale di login. L'installazione è completa.

---