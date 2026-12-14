<?php

namespace VVTS\Classes;

require_once(dirname(__FILE__) . "/../autoload.php");

use \SQLite3;
use \RuntimeException;
use \VVTS\Interfaces\ITokenStorage;

class SqliteTokenStorage implements ITokenStorage {
    var $hSqlite;

    /*
     * the database used to live at a fixed name in the shared, world-writable
     * temp directory, where another local user could create it (or a symlink)
     * first and so read or change test results. use VVTS_DB_PATH if set,
     * otherwise a private directory that only this user can access.
     */
    static function GetDatabasePath() {
        $szPath = getenv("VVTS_DB_PATH");
        if ($szPath !== false && $szPath !== "") {
            return $szPath;
        }

        $szUser = function_exists("posix_geteuid") ? strval(posix_geteuid()) : get_current_user();
        $szDir = sys_get_temp_dir() . "/vvts-" . preg_replace('/[^A-Za-z0-9_-]/', "_", $szUser);
        if (!is_dir($szDir) && !@mkdir($szDir, 0700)) {
            throw new RuntimeException("cannot create database directory " . $szDir);
        }
        clearstatcache();
        $aStat = @lstat($szDir);
        if (
            $aStat === false ||
            is_link($szDir) ||
            ($aStat["mode"] & 0077) !== 0 ||
            (function_exists("posix_geteuid") && $aStat["uid"] !== posix_geteuid())
        ) {
            throw new RuntimeException("database directory " . $szDir . " is not private to this user");
        }
        return $szDir . "/vvts_tokenstorage.sqlite";
    }

    function __construct() {
        $this->hSqlite = new SQLite3(self::GetDatabasePath());
        $this->hSqlite->query(
            "CREATE TABLE IF NOT EXISTS `tokens` (" .
	            "`token`	TEXT NOT NULL UNIQUE," .
	            "`status`	INTEGER NOT NULL," .
	            "`expiry`	INTEGER NOT NULL," .
	            "PRIMARY KEY(`token`)" .
            ");"
        );
        $this->hSqlite->query("CREATE UNIQUE INDEX IF NOT EXISTS `token_index` ON `tokens` (`token`);");
        $this->hSqlite->query("CREATE INDEX IF NOT EXISTS `expiry_index` ON `tokens` (`expiry`);");
    }

    function CleanExpired() {
        $dwNow = intval(microtime(1) / 1000);
        $hStatement = $this->hSqlite->prepare("DELETE FROM `tokens` where `expiry` < :now;");
        $hStatement->bindValue(":now", $dwNow);
        $hStatement->execute();
    }

    function StoreToken($szToken, $dwLifetime) {
        $hStatement = $this->hSqlite->prepare("INSERT INTO `tokens` (`token`, `status`, `expiry`) VALUES (:token, :status, :expiry);");
        $dwExpiry = intval(microtime(1) / 1000) + $dwLifetime;
        $hStatement->bindValue(":token", $szToken);
        $hStatement->bindValue(":status", STATUS_NOT_FLAGGED);
        $hStatement->bindValue(":expiry", $dwExpiry);
        $hStatement->execute();
        $this->CleanExpired();
    }

    function FlagToken($szToken) {
        $hStatement = $this->hSqlite->prepare("UPDATE `tokens` SET `status` = :status WHERE `token` = :token;");
        $hStatement->bindValue(":status", STATUS_FLAGGED);
        $hStatement->bindValue(":token", $szToken);
        $hStatement->execute();
        $this->CleanExpired();
    }

    function RetrieveFlag($szToken) {
        $hStatement = $this->hSqlite->prepare("SELECT `status` FROM `tokens` WHERE `token` = :token;");
        $hStatement->bindValue(":token", $szToken);
        $hResult = $hStatement->execute();
        $adwResult = $hResult->fetchArray(SQLITE3_NUM);
        $this->CleanExpired();
        if ($adwResult === false) {
            return STATUS_NONEXISTENT;
        }
        return intval($adwResult[0]);
    }
}

?>