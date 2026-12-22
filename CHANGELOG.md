Changelog
=========

8.5.0 (2026-12-22)

This release fixes several security issues, please update. Some of the fixes change the behavior ("breaking" below).
They are in a minor version, so that you get them with a normal update. PHP >= 8.0 is needed, with PHP 7 Composer keeps installing 8.4.0 (see 8.4.1).

- security: the keys of an array value (the "+" / "-" syntax, e.g. `['page_template' => ['page_template +' => 1]]`) are never used as SQL; the keys of an array value can come from a request, so this affects every "insert()", "update()", "select()", "delete()", "Helper::copyTableRow()" and "Helper::phoneticSearch()" call that gets unchecked request values
- security: "query()" replaces all placeholders at once; before, a "?" or ":name" in an already inserted value could be replaced, too: if "?" and ":name" are used in the same query, if there are named parameters that are not used in the query, and if the connection is lost and the query is executed again after the reconnect
- security / breaking: the name of a ":name"-placeholder can only contain letters, numbers, "_" and non-ASCII chars, and it must be the complete name (":id" does not replace the start of ":id2"); before, the name of a parameter (e.g. from JSON input) could match other parts of the SQL
- security: an object with "__toString()" as value (e.g. in "query()", "select()" or "insert()") keeps a quote at the end of its text; before, only the escaping backslash was left, so the string stayed open in the SQL and the next value could become SQL (strings are not affected)
- security: a value that would end the quotes or the comment around its placeholder (e.g. a string for `'?'` or `'%:name%'`) is an error and the query is not executed; before, the value could become SQL (values that can not end them, e.g. numbers, are still inserted)
- breaking: an empty array as value of a placeholder in "query()" is an error and the query is not executed; before, the placeholder was only removed, so e.g. a comment could start or end there
- the order of named parameters does not need to be the same as in the query anymore, and the same ":name" can be used more than once (but in quotes or comments, a name that was already replaced is not changed)
- security / breaking: an empty array as value in a "WHERE"-array (e.g. `['foo' => []]`, possible with JSON input) throws an "InvalidArgumentException"; before, the condition was missing in the query, so e.g. "delete()" removed too many rows ("IN", "NOT IN" and "BETWEEN" with an empty array are still a SQL error)
- breaking: the "+" / "-" syntax only accepts the same column and one number, and only in the data of "insert()" / "update()"; everything else (another column, a text, a "WHERE"-array) throws an "InvalidArgumentException"
- security / breaking: numbers and booleans in a "WHERE"-array are quoted for "=", "<>", "IN" and "NOT IN"; before, MySQL compared a text column with them as numbers, so e.g. `['token' => 0]` or `['token' => false]` (possible with JSON input) matched every text that does not start with a number, and `['token' => 5]` matched "5xyz". Number columns work as before. What is different: a "DATE" / "DATETIME" / "TIMESTAMP" column can not be compared with `0` (use '0000-00-00'), a "YEAR" column with `0` needs '0000', an "ENUM" / "SET" column is compared with its text and not with its index, a number in a "JSON" column does not match in MySQL, and `INF` / `NAN` throw an "InvalidArgumentException" instead of a SQL error
- security: the error box ("echo_on_error") escapes the error message and the SQL in the HTML, and it is not shown for requests with a forwarding header ("X-Forwarded-For", "X-Real-IP" or "Forwarded"); before, all visitors were "localhost" behind a proxy on the same host, if there is no own "checkForDev()"-function
- fix `['page_template' => ['page_template +' => 0]]`: it did set the column to 0
- fix the phpdoc of "fetchAllArrayyYield()" and "getAllTables()" for "voku/arrayy" 7.12: PHPStan reported their return types

8.4.4 (2026-12-18)

- fix "DB::connect()" with Doctrine: the connect error message contains the error info again (it ended in "1" and the info was printed instead)
- fix "DB::ping()": returns false instead of nothing when there is no usable connection
- fix warning handling: a failed "mysqli::get_warnings()" call no longer leads to an error
- "DB::affected_rows()" always returns an int; "Prepare" always passes a "values" list when it binds interpolated parameters
- CI runs PHPStan 2 (level 8) on "src/"

8.4.3 (2026-12-18)

- allow "symfony/property-access" `~7.0`: 8.4.2 allowed 6.x and 8.x but skipped 7.x, so PHP 8.2 and 8.3 (Symfony 8 needs PHP 8.4) stayed on 6.4

8.4.2 (2026-12-18)

- fix "Helper::phoneticSearch()": a NULL value in the searched column no longer throws a TypeError (the row is skipped, it has no words to match), and native INT/FLOAT values from mysqlnd are searched as strings
- allow "symfony/property-access" `~8.0` next to `~2.8 || ~3.3 || ~4.0 || ~5.0 || ~6.0`

8.4.1 (2026-12-17)

- fix PHP 8.2+ deprecation notice: replace `"${offset}"` string interpolation in "Result" with `"{$offset}"`
- require "voku/simple-cache" `~6.0` (was `~4.0`); simple-cache 6 requires PHP >= 8.0, so on PHP 7 Composer keeps installing 8.4.0

8.4.0 (2026-12-17)

- fix PHP >= 8.1: "Prepare::execute()" is compatible with "mysqli_stmt::execute(?array $params = null)" again (before, loading the class was a fatal error); the optional "$params" are passed on to "mysqli_stmt::execute()"
- allow "voku/portable-utf8" `^7.0` next to `^6.x` (7.0 requires "voku/portable-ascii" `^3.0`); the "UTF8" methods used here (cleanup, html_entity_decode, json_encode, str_replace_last) return the same results with both; installing 7.x needs "voku/phonetic-algorithms" 6.0 (5.0 still requires portable-utf8 `~6.0`)
- allow "voku/phonetic-algorithms" `^6.0` next to `~5.0`: the API used here ("Phonetic::phonetic_matches()") is unchanged; 6.0 adds languages and changes some "PhoneticGerman" codes (e.g. "C" after "R"), so codes stored from an older version can differ

8.3.1 (2022-07-29)

- fix sql syntax of "BETWEEN" queries
- update "symfony/property-access"

8.3.0 (2022-01-13)

- remove get_magic_quotes_gpc() -> fix for php8 (thanks @etlam)
- "Prepare" -> throw exception on sql prepare errors
- more fixes for php8

8.2.10 (2021-11-12)

- "Helper" -> fix for php8

8.2.9 (2020-08-23)

- "DB" -> ignore more invalid mysql warnings (fix typo)

8.2.8 (2020-08-23)

- "DB" -> ignore more invalid mysql warnings
- "DB" -> sync behavior of "beginTransaction()" for mysqli & doctrine

8.2.7 (2020-02-23)

- update "symfony/property-access"

8.2.6 (2020-02-05)

- "DB" -> check for mysql warnings

8.2.5 (2020-01-19)

- fix "Select IN causing issues" (#46)

8.2.4 (2019-11-29)

- update dependencies

8.2.3 (2019-11-28)

- fix error handling for "MySQL server has gone away"

8.2.2 (2019-11-24)

- fix php notice -> "Undefined index: file"

8.2.1 (2019-11-21)

- fix caching of query results

8.2.0 (2019-11-21)

- use "yield" and "references" to save more memory

8.1.0 (2019-11-18)

- fix errors reported by phpstan (level 7)
- "Result" -> add more log + debug information
- "DB" -> add support for "flags"


8.0.6 (2019-10-08)

- "Result" -> fix DECIMAL is a "string"-format for numbers


8.0.5 (2019-07-31)

- "Prepare" -> fix type compatibility with "mysqli_stmt"


8.0.4 (2019-07-25)

- update dependencies
- extend "Debug::logger"
- fix errors reported by phpstan (level 7)


8.0.3 (2019-02-24)

- "DB" -> replace "DateTime" check to "DateTimeInterface"
- update "simple-cache" v3.2 -> v4.0


8.0.2 (2019-02-13)

- fix php warning, if the db config contains multi-array


8.0.1 (2019-01-11)

- fix usage of "Arrayy"


8.0.0 (2018-12-21)

- move "Active Record"-classes into a separate repository
  -> https://github.com/voku/simple-active-record


7.4.1 (2018-11-23)

- add support for "+" and "-" for DB->update()


7.4.0 (2018-11-11)

- add support for PDO connection as parent driver (via Doctrine/DBAL)


7.3.0 (2018-11-03)

- simple active record -> use "@property" phpdoc type check via Arrayy


7.2.1 (2018-06-19)

- optimize for PHP >= 7.0
- fix doc / examples for the simple active record
- add more tests


7.2.0 (2018-06-04)

- add support for Doctrine/DBAL as parent driver


7.1.4 (2018-04-28)

- DB->_parseQueryParamsByName() is private now (only internal usage)


7.1.3 (2018-04-27)

- optimize the "escape" function
- do not trim the input string


7.1.2 (2018-04-27)

- optimize performance for the query builder


7.1.1 (2018-02-13)

- "DB" -> implement "re_connect" for "DB::getInstance()"


7.1.0 (2018-01-21)

- "define constants for default_result_type"
- add usage of "yield" via "Result->fetchAllYield()"


7.0.2 (2018-01-07)

- use static cache for the temporary parse-key


7.0.1 (2018-01-02)

- fix for "DB->query()" + '?' (old sql-style)


7.0.0 (2017-12-23)

- update "Portable UTF8" from v4 -> v5

-> this is a breaking change without API-changes - but the requirement from
   "Portable UTF8" has been changed (it no longer requires all polyfills from Symfony)


6.1.1 (2017-12-21)

- "DB" -> simplify -> !is_array(val) { \[val\] } to val = (array)val


6.1.0 (2017-12-14)

- add "DB->setConfigExtra()"


6.0.3 (2017-12-03)

- fix logging + PHP 7.0


6.0.2 (2017-12-03)

- update "voku/simple-cache"


6.0.1 (2017-12-01)
- fix declaration of voku\db\Prepare::prepare (mysqli_stmt::prepare)
- micro optimization
- update phpunit-config


6.0.0 (2017-11-13)
- "php": ">=7.0"
  * drop support for PHP < 7.0
  * use "strict_types"


5.4.8 (2017-12-20)

- add "setConfigExtra()" (backport)

5.4.7 (2017-10-15)

- improve "DB->close()" + tests

5.4.6 (2017-10-14)

- fix + test for double connection close

5.4.5 (2017-10-11)

- "ActiveRecord" -> fix return values from DB-class

5.4.4 (2017-09-28)

- fix "insert()", "delete()", etc. with empty string input

5.4.3 (2017-09-28)

- fix -> DB->escape() (same fix as for "DB->secure()")

5.4.2 (2017-09-15)

- fix -> DB->secure()

5.4.1 (2017-09-08)

- update php-docs
- DB->set_convert_null_to_empty_string(false) -> NULL === 'NULL'

5.4.0 (2017-09-03)

- update docs + examples
- fix code-style
- add ActiveRecord::fetchEmpty()

5.3.1 (2017-09-03)

- update docs + examples
- DB->set_convert_null_to_empty_string() -> is deprecated

5.3.0 (2017-09-03)

- "ActiveRecord" -> add more fetch methods
- "ActiveRecord" -> fix "resetDirty()"

5.2.1 (2017-09-03)

- DB->table_exists() && DB->num_rows() -> fix + tests

5.2.0 (2017-09-02)

- add "ActiveRecord"-class + doc + tests

5.1.0 (2017-08-26)

- SSL connection for mysqli
- fix custom-exceptions
- fix transaction-handling
- add new parameter via ":column" (_parseQueryParamsByName)
- foreach for the result-object
- __invoke for the "DB"-class -> e.g.: $result = $db('SELECT ...');
- __invoke for the "Result"-class -> e.g.: $result(function ($result) use (&$foo) { }
- add DB->transact() + doc + tests
- add DB->select_db()
- the "Result"-class now implements "\Countable, \SeekableIterator, \ArrayAccess" interfaces
- add Result->fetchCallable() + doc + tests

5.0.0 (2017-08-10)

- update vendor

5.0.0 (2017-07-22)

- throw custom-exceptions and throw them only if needed

- DBConnectException: will be thrown from DB->connect()
- DBGoneAwayException: will be thrown by "server has gone away"-error
- QueryException: will be thrown by "query"-error

4.4.3 (2017-05-22)

- fix return types of "fetchArray()" / "fetchArrayy()"

4.4.2 (2017-05-21)

- fix return of "DB->ping()" -> if there isn't a link to the db

4.4.1 (2017-05-05)

- add caching for "Helper::phoneticSearch()" + tests

4.4.0 (2017-04-10)

- use a new version of "Arrayy" (vendor)
- use "DB->_parseArrayPair()" in te "Helper"-Class
- use the "phonetic-algorithms" in the database-layer
- only internal re-naming of static variable
- update / fix php-doc

4.3.1 (2017-04-03)

- add the "$databaseName"-parameter to "Helper::copyTableRow()" and "Helper::getDbFields()"

4.3.0 (2017-03-31)

- add "Result->fetchAllColumn()"
- add new parameter for "Result->fetchColumn()"
- fix usage of optional "$database"-parameter for $db->replace()

4.2.6 (2017-03-29)

- fix usage of optional "$database"-parameter for $db->insert() / $db->select() / $db->update()

4.2.5 (2017-03-24)

- fix "DB->quote_string()" -> now we can also process already backtick-quoted strings
- simplify some "if"-statements

4.2.4 (2017-03-15)

- optimize "DB->escape()"

4.2.3 (2017-03-09)

- prepare for PHP7 and "declare(strict_types=1);"
- use new version of "Portable-UTF8"-vendor via composer.json

4.2.2 (2017-01-23)

- fix "Result->cast()" for PHP 5.3 without mysqlnd

4.2.1 (2017-01-10)

- fix "Helper::getDbFields()" for database+table name

4.2.0 (2017-01-09)

- use new version of the "Arrayy"-class (vendor)

4.1.2 (2016-12-22)

- use "UTF8::json_encode()" in the "Result"-object
- add more alias-functions for "Arrayy"-usage
- add more php-docs for the "Result"-object

4.1.0 (2016-12-21)

- add "Prepare->execute_raw()" -> without debugging or logging

4.0.1 (2016-12-19)

- use parameter (array) check for DB->update() / DB->insert() / DB->replace()
- optimize memory usage from Helper->copyTableRow()
- simplify some code

4.0.0 (2016-12-16)

- edit "Prepare->execute()" -> the method will now return an "Result"-object for SELECT queries

WARNING: If you already use "Prepare->execute()" for SELECT-queries, you need to change your code,
         because the method will now return an "Result"-object instead of true on success.

3.0.4 (2016-11-02)

- fixed "_parseQueryParams()" (e.g. $0 should not replaced by php)

3.0.3 (2016-09-01)

- fixed "copyTableRow()" (do not escape non selected data)

3.0.2 (2016-08-18)

- use "utf8mb4" if it's supported

3.0.1 (2016-08-15)

- fixed usage of (float)

3.0.0 (2016-08-15)
------------------

- merge "secure()" and "escape()" methods
- convert "DateTime"-object to "DateTime"-string via "escape()"
- check magic method "__toString" for "escape()"-input

WARNING: Use "set_convert_null_to_empty_string(true)" to be compatible with the <= 2.0.x tags.

2.0.5/6 (2016-08-12)
------------------

- use new version of "portable-utf8" (3.0)

2.0.4 (2016-07-20)
------------------

- use "assertSame" instead of "assertEquals" (PhpUnit)
- fix "DB->escape()" usage with arrays

2.0.3 (2016-07-11)
------------------

- fix used of "MYSQLI_OPT_INT_AND_FLOAT_NATIVE"
        -> "Type: Notice Message: Use of undefined constant MYSQLI_OPT_INT_AND_FLOAT_NATIVE"


2.0.2 (2016-07-11)
------------------

- fixed return from "DB->qry()"
        -> e.g. if an update-query updated zero rows, then we return "0" instead of "true" now


2.0.1 (2016-07-11)
------------------

- fixed return from "DB->query()" and "Prepare->execute()"
        -> e.g. if an update-query updated zero rows, then we return "0" instead of "true" now


2.0.0 (2016-07-11)
------------------

INFO: There was no breaking API changes, so you can easily upgrade from 1.x.

- use "MYSQLI_OPT_INT_AND_FLOAT_NATIVE" + fallback
- fixed return statements from "DB"-Class e.g. from "query()", "execSQL()"
- don't use "UTF8::html_entity_decode()" by default
- added "Prepare->bind_param_debug()" for debugging and logging prepare statements
