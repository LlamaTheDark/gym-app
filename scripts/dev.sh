#!/bin/bash
#
# dev.sh
#   starts local testing server
#

set -a
source .env.development
set +a

php -S localhost:8080 -t public
