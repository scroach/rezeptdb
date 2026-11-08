
[![Travis (.org)](https://img.shields.io/travis/scroach/rezeptdb?style=for-the-badge)](https://travis-ci.org/github/scroach/rezeptdb)
[![Coveralls github](https://img.shields.io/coveralls/github/scroach/rezeptdb?style=for-the-badge)](https://coveralls.io/github/scroach/rezeptdb)

# How to install

Requirements: PHP 8.5+ and MySQL/MariaDB.

```
# download the source code
git clone https://github.com/scroach/rezeptdb

# install dependencies
composer install

# update database settings
vim .env

# create database if it does not exist
php bin/console doctrine:database:create

# run database migrations
php bin/console doctrine:migrations:migrate

# import doctrine test fixtures into database 
php bin/console doctrine:fixtures:load

# create the first user (public registration is disabled)
php bin/console app:create-user admin admin@example.com
```

# Configuration and secrets

Keep real secrets out of the committed `.env` file. Create a `.env.local`
(git-ignored) or set environment variables in production:

```
APP_SECRET=change-me
DATABASE_URL=mysql://user:pass@localhost:3306/rezeptdb
MAILER_DSN=null://localhost
```

Optional maintenance command for legacy data:

```
php bin/console app:download-missing-images
```

# Docs

* https://symfony.com/doc/current/index.html
* https://symfony.com/doc/master/bundles/DoctrineMigrationsBundle/index.html
* https://www.doctrine-project.org/projects/migrations.html
* https://semantic-ui.com/
