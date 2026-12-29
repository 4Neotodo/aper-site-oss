#!/usr/bin/env python3
"""
批量图片导入与同步脚本 - MariaDB兼容最终版
完整解决Docker+MariaDB环境批量图片导入问题
"""

import os
import sys
import subprocess
import time
from pathlib import Path
from openpyxl import load_workbook

# 配置常量  
IMG_DIR = "import_images"
AUDIT_XLSX = "import_audit.xlsx"
ALLOWED_ACTIONS = {"新增", "覆盖", "跳过"}
LOG_FILE = "issues/import_media_操作日志.md"

def create_log(message, level="INFO"):
    """记录操作日志"""
    timestamp = time.strftime('%Y-%m-%d %H:%M:%S')
    log_entry = f"[{timestamp}] {level}: {message}"
    print(log_entry)
    
    os.makedirs('issues', exist_ok=True)
    with open(LOG_FILE, 'a', encoding='utf-8') as f:
        f.write(log_entry + '\n')

def find_media_by_filename(filename):
    """精确匹配文件名主干，忽略标点符号变化和空格"""
    try:
        # 使用wp-cli post list获取attachment标题
        cmd = [
            'docker', 'compose', 'exec', 'wpcli',
            'wp', 'post', 'list', 
            '--allow-root', '--path=/var/www/html',
            '--post_type=attachment',
            '--format=csv',
            '--fields=ID,post_title'
        ]
        result = subprocess.run(cmd, capture_output=True, text=True)
        
        # 生成无标点的主干文件名
        import re
        
        # 提取当前文件名主干（去除扩展名）
        current_base = re.sub(r'[^\w\s]', '', Path(filename).stem.lower())
        current_base = re.sub(r'\s+', '', current_base)  # 去除所有空格
        
        for line in result.stdout.strip().split('\n')[1:]:  # 跳过表头
            if not line.strip():
                continue
                
            # 解析CSV格式：ID,"title"
            try:
                parts = line.strip().split('","')
                if len(parts) >= 2:
                    media_id = parts[0].strip('"')
                    title = parts[1].strip('"')
                    
                    # 生成数据库标题主干
                    db_base = re.sub(r'[^\w\s]', '', title.lower())
                    db_base = re.sub(r'\s+', '', db_base)
                    
                    if current_base == db_base:
                        create_log(f"精确文件名匹配: {filename}({current_base}) -> ID {media_id}标题({db_base})")
                        return media_id
            except:
                continue
                    
        create_log(f"未找到精确匹配文件: {filename}", "DEBUG")
        return None
    except Exception as e:
        create_log(f"文件查找异常: {e}", "ERROR")
        return None

def delete_media_attachment(media_id):
    """删除媒体"""
    try:
        cmd = [
            'docker', 'compose', 'exec', 'wpcli', 
            'wp', 'media', 'delete', str(media_id), '--force',
            '--allow-root', '--path=/var/www/html'
        ]
        result = subprocess.run(cmd, capture_output=True, text=True)
        return result.returncode == 0
    except:
        return False

def import_single_image(filename, title, caption, alt):
    """导入单张图片"""
    try:
        container_path = f'/var/www/html/{IMG_DIR}/{filename}'
        cmd_parts = [
            'docker', 'compose', 'exec', 'wpcli',
            'wp', 'media', 'import', container_path, 
            '--allow-root', '--path=/var/www/html'
        ]
        
        # 添加元数据
        if title and str(title).strip():
            cmd_parts += [f'--title={str(title).strip()}']
        if caption and str(caption).strip(): 
            cmd_parts += [f'--caption={str(caption).strip()}']
        if alt and str(alt).strip():
            cmd_parts += [f'--alt={str(alt).strip()}']
        
        result = subprocess.run(cmd_parts, capture_output=True, text=True)
        
        # 处理Docker警告后提取ID
        lines = [line.strip() for line in result.stdout.strip().split('\n') if line.strip()]
        for line in lines:
            if 'imported as attachment ID' in line.lower():
                id_parts = line.split()
                return id_parts[-1] if id_parts else None
        
        return lines[-1] if lines else None
    except Exception as e:
        create_log(f"导入异常: {e}", "ERROR")
        return None

def main():
    """主控制流程"""
    print("🚀 批量图片导入脚本 (MariaDB+Docker最终版)")
    print("="*50)
    
    # 验证基本文件
    required = [AUDIT_XLSX, IMG_DIR]
    for path in required:
        if not Path(path).exists():
            print(f"❌ 缺少必需文件: {path}")
            return 1
    
    # 读取Excel  
    try:
        wb = load_workbook(AUDIT_XLSX)
        ws = wb.active
        max_row = ws.max_row
    except Exception as e:
        print(f"❌ Excel读取失败: {e}")
        return 1
    
    # 导入确认
    action_summary = {"新增": 0, "覆盖": 0, "跳过": 0}
    total_files = 0
    
    for row_num in range(2, max_row + 1):
        filename = str(ws.cell(row_num, 1).value or '').strip()
        action = str(ws.cell(row_num, 3).value or '').strip()
        if filename and action in action_summary:
            action_summary[action] += 1
            total_files += 1
    
    action_count = action_summary['新增'] + action_summary['覆盖']
    if action_count == 0:
        print(f"\n⚠️  {total_files} 个文件中无需导入，全部跳过！")
        return 0
    
    print(f"\n📊 准备处理 {total_files} 个文件：")
    print(f"🆕 新增: {action_summary['新增']} 个")
    print(f"🔄 覆盖: {action_summary['覆盖']} 个") 
    print(f"⏭️ 跳过: {action_summary['跳过']} 个")
        
    confirm = input(f"\n确认导入 {action_count} 个文件吗？ [y/N]: ").strip().lower()
    if confirm not in ['y', 'yes', 'y', '是', 'ok', '确定']:
        print("🛑 取消导入操作")
        return 0
    print()
    
    # 处理数据
    stats = {"新增": 0, "覆盖": 0, "跳过": 0, "失败": 0}
    
    for row_num in range(2, max_row + 1):
        filename = str(ws.cell(row_num, 1).value or '').strip()
        action = str(ws.cell(row_num, 3).value or '').strip()
        title = str(ws.cell(row_num, 4).value or '')
        caption = str(ws.cell(row_num, 5).value or '')
        alt = str(ws.cell(row_num, 6).value or '')
        
        if not filename:
            continue
        
        print(f"📁 [{row_num-1}/{max_row-1}] {filename}...", end="")
        
        if action not in ALLOWED_ACTIONS:
            stats["失败"] += 1
            print(f" ❌ 操作无效: {action}")
            continue
        
        if action == "跳过":
            stats["跳过"] += 1
            print(" ⏭️")
            continue
        
        # 大小写扩展名处理
        actual_file = None
        img_path = Path(IMG_DIR)
        for file in img_path.iterdir():
            if file.is_file() and file.stem.lower() == Path(filename).stem.lower():
                actual_file = file.name
                break
        
        if not actual_file:
            stats["失败"] += 1
            print(" ❌ 文件不存在")
            create_log(f"文件不存在: {filename}")
            continue
        
        filename = actual_file  # 使用实际文件名
        
        final_action = action
        if action == "覆盖":
            existing_id = find_media_by_filename(filename)
            if existing_id:
                delete_media_attachment(existing_id)
                final_action = "新增"
            else:
                final_action = "新增"
        
        # 执行导入
        media_id = import_single_image(filename, title, caption, alt)
        
        if media_id:
            stats[final_action] += 1
            print(f" ✅ {final_action}({media_id})")
            create_log(f"{final_action}成功: {filename} -> {media_id}")
        else:
            stats["失败"] += 1
            print(" ❌")
    
    # 结果汇总
    print(f"\n🎉 批量导入完成！")
    print(f"🆕 新增: {stats['新增']} 个")
    print(f"🔄 覆盖: {stats['覆盖']} 个")
    print(f"⏭️ 跳过: {stats['跳过']} 个") 
    print(f"❌ 失败: {stats['失败']} 个")
    print("="*50)
    
    return 0

if __name__ == "__main__":
    if os.environ.get("APER_OSS_ENABLE_LOCAL_IMPORT") != "1":
        raise SystemExit("Local demo writes disabled; use an isolated compose project and set APER_OSS_ENABLE_LOCAL_IMPORT=1 explicitly.")
    sys.exit(main())