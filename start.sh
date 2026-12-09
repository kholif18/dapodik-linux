#!/bin/bash
SCRIPT_DIR="$( cd "$( dirname "${BASH_SOURCE[0]}" )" &> /dev/null && pwd )"
cd "$SCRIPT_DIR"

docker compose up -d
echo "Dapodik 2027 telah diaktifkan."
echo "Buka peramban: http://localhost:5774"
