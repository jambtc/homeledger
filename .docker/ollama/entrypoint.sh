#!/bin/bash
set -e

# Start ollama serve in background
ollama serve &
SERVE_PID=$!

# Wait for ollama to be ready
echo "[ollama-init] Waiting for Ollama to start..."
for i in $(seq 1 30); do
    if ollama list >/dev/null 2>&1; then
        echo "[ollama-init] Ollama is ready."
        break
    fi
    sleep 1
done

# Detect available RAM and select model accordingly
TOTAL_RAM_KB=$(grep MemTotal /proc/meminfo | awk '{print $2}')
AVAIL_MB=$((TOTAL_RAM_KB / 1024))
echo "[ollama-init] Available RAM: ${AVAIL_MB} MB"

if [ "$AVAIL_MB" -ge 10000 ]; then
    MODEL="gemma3:12b"
elif [ "$AVAIL_MB" -ge 5000 ]; then
    MODEL="gemma3:4b"
else
    MODEL="qwen2:1.5b"
fi

# Allow override via env
MODEL="${HL_LLM_MODEL:-$MODEL}"
echo "[ollama-init] Model: ${MODEL}"

# Pull only if not already present
BASE="${MODEL%%:*}"
if ollama list 2>/dev/null | grep -qi "^${BASE}"; then
    echo "[ollama-init] ${MODEL} already installed — skip pull."
else
    echo "[ollama-init] Pulling ${MODEL}..."
    ollama pull "$MODEL" || echo "[ollama-init] WARN: pull failed for ${MODEL}"
fi

echo "[ollama-init] Setup complete."

wait $SERVE_PID
