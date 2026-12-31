#!/bin/sh
set -eu

# The second first-parent commit of main is v0.1.34.
count=$(git rev-list --first-parent --count HEAD)
case "${1:-current}" in
    current) ;;
    next) count=$((count + 1)) ;;
    *) exit 2 ;;
esac
printf 'v0.1.%d\n' "$((32 + count))"
