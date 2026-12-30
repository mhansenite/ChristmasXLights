# Remote Falcon scheduled requests

This patch targets the [Remote Falcon FPP listener](https://github.com/Remote-Falcon/remote-falcon-plugin/blob/master/lib/listener_actions.php).
It only changes non-interrupt jukebox requests. When the next scheduled
Christmas song matches the request, FPP plays that slot normally. The listener
still fetches one request and observes its usual wait period. Other requests
and PSAs leave the remembered slot in place until the schedule advances.

The check assumes the fixed, repeating Christmas playlist and an unchanged
schedule during requests. If the listener starts during a request, it needs
to observe a scheduled song before it can recognize a match.

## Offline regression test

From this directory, set PLUGIN to a clean checkout of the plugin that
matches the player. Run with PHP 8 and patch installed.

```sh
set -eu
work=$(mktemp -d)
mkdir "$work/lib"
cp "${PLUGIN:?}/lib/listener_actions.php" "$PLUGIN/lib/listener_logic.php" "$work/lib/"
cp test.php "$work/lib/"
touch "$work/lib/listener_http.php" "$work/lib/listener_log.php"
patch -d "$work" -p1 < scheduled-request.patch
php "$work/lib/test.php"
```

The test replaces HTTP and logging with stubs. Before any live installation,
back up the installed listener and verify the patch against that version.
Plugin updates may overwrite the change or conflict with it.
