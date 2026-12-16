# XWiki Application for Nextcloud

## Introduction

This application integrates Nextcloud with XWiki. It allows users to search
and display XWiki content from Nextcloud.

Administrators add wikis that can be used from Nextcloud, and users
login to these wikis from Nextcloud so they can see content only they can
access.

The XWiki extension [Nextcloud Application](https://github.com/xwiki-contrib/application-nextcloud) should be installed on these wikis.
This will allow users to login to these instances from Nextcloud. If the
extension is not installed, users will only be able to search and display
contents available to guests.

### Search

![Search XWiki Content from Nextcloud](doc/search.png)

### Browsing XWiki Content (experimental)

![Browsing XWiki Content from Nextcloud](doc/browse.mp4)

## Audit log

With the `admin_audit` app enabled, the following actions are written to the audit log. Tokens are never logged.

| Operation | Logged when |
| --- | --- |
| `xwiki.account.connected` | A user connected their XWiki account to an instance through OpenID Connect. |
| `xwiki.token.created` | A user added an XWiki access token for an instance. |
| `xwiki.token.deleted` | A user removed their XWiki access token for an instance. |
| `xwiki.instance.created` | An admin added an XWiki instance. |
| `xwiki.instance.updated` | An admin replaced the URL of an XWiki instance. |
| `xwiki.instance.deleted` | An admin removed an XWiki instance. |

## Installation (for developers)

Place this app in **nextcloud/apps/**

## Building the app

The app can be built by using the provided Makefile by running:

    make

This requires the following things to be present:
* make
* which
* tar: for building the archive
* curl: used if phpunit and composer are not installed to fetch them from the web
* npm: for building and testing everything JS, only required if a package.json is placed inside the **js/** folder

The make command will install or update Composer dependencies if a composer.json is present and also **npm run build** if a package.json is present in the **js/** folder. The npm **build** script should use local paths for build systems and package managers, so people that simply want to build the app won't need to install npm libraries globally, e.g.:

**package.json**:
```json
"scripts": {
    "test": "node node_modules/gulp-cli/bin/gulp.js karma",
    "prebuild": "npm install && node_modules/bower/bin/bower install && node_modules/bower/bin/bower update",
    "build": "node node_modules/gulp-cli/bin/gulp.js"
}
```


## Publish to App Store

First get an account for the [App Store](http://apps.nextcloud.com/) then run:

    make && make appstore

The archive is located in build/artifacts/appstore and can then be uploaded to the App Store.

## Running tests
You can use the provided Makefile to run all tests by using:

    make test

This will run the PHP unit and integration tests and if a package.json is present in the **js/** folder will execute **npm run test**

Of course you can also install [PHPUnit](http://phpunit.de/getting-started.html) and use the configurations directly:

    phpunit -c phpunit.xml

or:

    phpunit -c phpunit.integration.xml

for integration tests
