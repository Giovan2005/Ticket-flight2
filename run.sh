#!/bin/sh

SCRIPT_DIR=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd) || exit 1

if ! command -v php >/dev/null 2>&1; then
	printf '%s\n' "Erreur : PHP n'est pas installé ou n'est pas dans le PATH." >&2
	exit 1
fi

cd "$SCRIPT_DIR" || exit 1
printf '%s\n' "Serveur démarré sur http://localhost:8000 (Ctrl+C pour arrêter)"
exec php -S localhost:8000 -t public
