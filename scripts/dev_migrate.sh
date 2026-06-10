#!/bin/bash

set -a
source .env.development
set +a

php scripts/migrate.php

