#!/usr/bin/env python3
import os
import sys
import csv
from openpyxl import Workbook, load_workbook
from openpyxl.worksheet.datavalidation import DataValidation

IMG_DIR = "import_images"
MEDIA_XLSX = "local_media.xlsx"  # 升级到Excel格式
MEDIA_CSV = "local_media.csv"    # 备用兼容
AUDIT_XLSX = "import_audit.xlsx"
ACTIONS = ["新增", "覆盖", "跳过"]
IMG_EXTS = {'.jpg', '.jpeg', '.png', '.gif', '.webp', '.bmp', '.tiff'}

import re
def standardize_filename(filename):
    """
    严格的主干+序号标准化：区分不同序号，识别等价命名
    1. 忽略扩展名
    2. 统一处理分隔符：空格、括号、下划线、连字符都标准化为连字符
    3. 提取主干和序号，标准格式："主干-序号"
    4. 处理特殊标记如「_副本」
    5. 排除WordPress自动添加的序号（多种格式）
    """
    # 提取文件名部分，忽略扩展名
    name = os.path.splitext(filename)[0].strip()
    
    # 第一步：排除WordPress自动添加的序号（多种格式）
    # 格式1：主干-序号-数字 （如 man-4-1.png -> man-4）
    # 格式2：主干_序号-数字 （如 man_4-1.png -> man_4）
    # 格式3：主干 序号-数字 （如 man 4-1.png -> man 4）
    
    # 处理连字符分隔的WordPress序号
    parts_hyphen = name.split('-')
    if len(parts_hyphen) >= 3 and parts_hyphen[-1].isdigit():
        name = '-'.join(parts_hyphen[:-1])
    
    # 处理下划线分隔的WordPress序号
    parts_underscore = name.split('_')
    if len(parts_underscore) >= 2:
        # 检查最后一部分是否为 "-数字" 格式
        last_part = parts_underscore[-1]
        if last_part.startswith('-') and last_part[1:].isdigit():
            # 重组为 "主干_序号"，去掉WordPress添加的序号
            name = '_'.join(parts_underscore[:-1])
    
    # 处理空格分隔的WordPress序号
    parts_space = name.split()
    if len(parts_space) >= 2:
        # 检查最后一部分是否为 "-数字" 格式
        last_part = parts_space[-1]
        if last_part.startswith('-') and last_part[1:].isdigit():
            # 重组为 "主干 序号"，去掉WordPress添加的序号
            name = ' '.join(parts_space[:-1])
    
    # 第二步：统一所有分隔符为连字符，并标准化序号格式
    # 统一处理：空格、括号、下划线都转换为连字符
    # 但要特别注意：括号内的序号是有效的用户序号，不是WordPress添加的
    normalized = re.sub(r'[\s\[\]_]+', '-', name)
    # 特殊处理括号：将 (数字) 转换为 -数字
    normalized = re.sub(r'\(([0-9]+)\)', r'-\1', normalized)
    
    # 去掉中文字符（保留英文字符、数字、连字符）
    normalized = re.sub(r'[一-鿿]+', '', normalized)
    
    # 处理副本标记
    normalized = re.sub(r'_副本.*', '_副本', normalized, flags=re.IGNORECASE)
    
    # 提取序号（现在是标准化的 "主干-序号" 格式）
    # 但是要注意：可能还有WordPress添加的序号没有完全排除干净
    # 再次检查并排除可能的WordPress序号格式
    
    # 处理可能的残留WordPress序号：主干-序号-数字
    wp_number_match = re.search(r'^([a-zA-Z0-9]+)-([0-9]+)-([0-9]+)$', normalized)
    if wp_number_match:
        # 这是WordPress格式：主干-序号-自动序号，只取主干和序号部分
        stem = wp_number_match.group(1)
        number = wp_number_match.group(2)
        base_key = f"{stem}-{number}"
    else:
        # 正常的序号提取
        number_match = re.search(r'-([0-9]+)$', normalized)
        backup_match = re.search(r'_副本$', normalized, re.IGNORECASE)
        
        if backup_match:
            stem = re.split(r'_副本', normalized)[0].rstrip('-')
            base_key = f"{stem}_副本"
        elif number_match:
            number = number_match.group(1)
            stem = re.split(r'-[0-9]+$', normalized)[0].rstrip('-')
            # 清理可能多余的分隔符
            stem = re.sub(r'-+', '-', stem).strip('-')
            base_key = f"{stem}-{number}"  # 不填充零，保持原数字
        else:
            # 无序号的情况，清理多余的分隔符
            stem = re.sub(r'-+', '-', normalized).strip('-')
            base_key = f"{stem}-00"
        
    return base_key.lower()

def get_existing_filenames_from_xlsx(media_xlsx):
    """获取标准化后的文件名主干"""
    existing = set()
    try:
        wb = load_workbook(media_xlsx)
        ws = wb.active
        for row in ws.iter_rows(min_row=2, values_only=True):
            if len(row) >= 5:
                guid = str(row[4])
                if guid:
                    base = standardize_filename(os.path.basename(guid))
                    existing.add(base)
        return existing
    except Exception as e:
        print(f"❌ 无法读取Excel文件 {media_xlsx}: {e}")
        return set()

def get_existing_filenames_from_csv(media_csv):
    """CSV 文件标准化主干备用"""
    existing = set()
    try:
        with open(media_csv, newline='', encoding='utf-8') as f:
            reader = csv.DictReader(f)
            for row in reader:
                guid = row.get('guid', '')
                if guid:
                    base = standardize_filename(os.path.basename(guid))
                    existing.add(base)
        return existing
    except Exception as e:
        print(f"❌ 无法读取CSV文件 {media_csv}: {e}")
        return set()

def get_existing_filenames():
    """智能选择数据源：优先使用Excel"""
    if os.path.exists(MEDIA_XLSX):
        print(f"✅ 使用Excel文件作为数据源: {MEDIA_XLSX}")
        return get_existing_filenames_from_xlsx(MEDIA_XLSX)
    elif os.path.exists(MEDIA_CSV):
        print(f"⚠️  回退到CSV数据源: {MEDIA_CSV}")
        return get_existing_filenames_from_csv(MEDIA_CSV)
    else:
        print(f"❌ 找不到数据源文件 ({MEDIA_XLSX} 或 {MEDIA_CSV})，默认无重复")
        return set()

def get_import_filenames(img_dir):
    """取得待导入图片列表"""
    files = [f for f in os.listdir(img_dir)
             if os.path.isfile(os.path.join(img_dir, f)) and os.path.splitext(f)[1].lower() in IMG_EXTS]
    return files

def main():
    existing = get_existing_filenames()
    import_files = get_import_filenames(IMG_DIR)
    if not import_files:
        print(f"未检测到任何待导入图片，请检查 {IMG_DIR} 目录！")
        return

    wb = Workbook()
    ws = wb.active
    ws.title = "审核导入"
    header = ['filename', 'status', 'action', 'title', 'caption', 'alt', 'url']
    ws.append(header)
    ws.auto_filter.ref = "A1:G1"

    has_duplicate = False
    for idx, fname in enumerate(import_files, start=2):
        base = standardize_filename(fname)
        status = '重复' if base in existing else '新增'
        if status == '重复':
            has_duplicate = True
        action = '跳过' if status == '重复' else '新增'
        row = [fname, status, action, '', '', '', '']
        ws.append(row)

    # Excel 数据验证提示
    try:
        dv = DataValidation(type="list", formula1='"新增,覆盖,跳过"', allow_blank=False, showDropDown=True)
        ws.add_data_validation(dv)
        for row_num in range(2, 2 + len(import_files)):
            dv.add(ws[f"C{row_num}"])
    except Exception:
        pass

    wb.save(AUDIT_XLSX)
    print(f"查重完成，结果已输出到 {AUDIT_XLSX}")
    if has_duplicate:
        print("提示：存在重复图片，请注意 action 设置！")

if __name__ == '__main__':
    main()