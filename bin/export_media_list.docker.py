#!/usr/bin/env python3
"""
WordPress媒体导出工具 - Excel版
修复中文乱码 + 重名检测
"""

import subprocess
import sys
import openpyxl
from openpyxl.styles import PatternFill
from collections import defaultdict
import csv
import io
import re

def sanitize_title(title):
    """标准化标题用于检测重复"""
    if not title:
        return ""
    # 去除特殊字符、括号、大小写差异
    clean = re.sub(r'[^\w\u4e00-\u9fff]', '', title.lower())
    return clean

def find_duplicates(data):
    """基于标准化标题检测重复项"""
    title_map = defaultdict(list)
    
    for item in data:
        title = sanitize_title(item.get('post_title', ''))
        if title:
            title_map[title].append(item['ID'])
    
    # 返回所有有重复项的IDs
    duplicate_ids = set()
    for title, ids in title_map.items():
        if len(ids) > 1:
            duplicate_ids.update(ids)
    
    return duplicate_ids

def main():
    try:
        # 获取WordPress媒体数据
        cmd = [
            'docker', 'compose', 'exec', 'wpcli',
            'wp', 'post', 'list',
            '--allow-root', '--path=/var/www/html',
            '--post_type=attachment',
            '--format=csv',
            '--fields=ID,post_title,post_excerpt,post_content,guid'
        ]
        
        result = subprocess.run(cmd, capture_output=True, text=True, encoding='utf-8')
        
        if result.returncode != 0:
            print(f"❌ 获取数据失败: {result.stderr}", file=sys.stderr)
            sys.exit(1)
        
        # 用csv模块正确解析
        csv_lines = result.stdout.strip().split('\n')
        if not csv_lines:
            print("❌ 无数据返回", file=sys.stderr)
            sys.exit(1)
        
        # 解析CSV数据
        csv_reader = csv.reader(csv_lines)
        headers = next(csv_reader)  # 跳过表头
        data = []
        
        for row in csv_reader:
            if len(row) >= 5:
                item = {
                    'ID': row[0],
                    'post_title': row[1],
                    'post_excerpt': row[2] if len(row) > 2 else "",
                    'post_content': row[3] if len(row) > 3 else "",
                    'guid': row[4] if len(row) > 4 else ""
                }
                data.append(item)
        
        if not data:
            print("❌ 无有效数据", file=sys.stderr)
            sys.exit(1)
        
        # 检测重复项
        duplicate_ids = find_duplicates(data)
        
        # 创建Excel工作簿
        wb = openpyxl.Workbook()
        ws = wb.active
        ws.title = "WordPress媒体清单"
        
        # 设置表头样式
        header_fill = PatternFill(start_color="366092", end_color="366092", fill_type="solid")
        duplicate_fill = PatternFill(start_color="FFFF99", end_color="FFFF99", fill_type="solid")
        headers = ['ID', 'post_title', 'post_excerpt', 'post_content', 'guid', '本地重复']
        
        for col, header in enumerate(headers, 1):
            cell = ws.cell(row=1, column=col, value=header)
            cell.fill = header_fill
        
        # 写入数据
        for row_idx, item in enumerate(data, 2):
            ws.cell(row=row_idx, column=1, value=item['ID'])
            ws.cell(row=row_idx, column=2, value=item['post_title'])
            ws.cell(row=row_idx, column=3, value=item['post_excerpt'])
            ws.cell(row=row_idx, column=4, value=item['post_content'])
            ws.cell(row=row_idx, column=5, value=item['guid'])
            
            # 标记重复
            is_duplicate = "是" if item['ID'] in duplicate_ids else ""
            ws.cell(row=row_idx, column=6, value=is_duplicate)
            
            # 高亮重复行
            if is_duplicate == "是":
                for col in range(1, 7):
                    ws.cell(row=row_idx, column=col).fill = duplicate_fill
        
        # 调整列宽
        column_widths = [8, 45, 35, 30, 70, 12]
        for col, width in enumerate(column_widths, 1):
            col_letter = openpyxl.utils.get_column_letter(col)
            ws.column_dimensions[col_letter].width = width
        
        # 保存文件
        output_file = "local_media.xlsx"
        wb.save(output_file)
        
        duplicate_count = len(duplicate_ids)
        print(f"✅ 已生成 {output_file} ({len(data)}条记录)")
        if duplicate_count > 0:
            print(f"⚠️  发现 {duplicate_count} 个重名文件，已用黄色高亮标记")
        else:
            print("✅ 未发现重名文件")
            
    except Exception as e:
        print(f"❌ 错误: {e}", file=sys.stderr)
        sys.exit(1)

if __name__ == '__main__':
    main()