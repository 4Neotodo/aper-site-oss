#!/usr/bin/env bash
set -euo pipefail

echo "🏗️  正在生成WordPress媒体清单(Excel版)..."
python3 bin/export_media_list.docker.py
echo "📊 导出完成！请查看 local_media.xlsx"