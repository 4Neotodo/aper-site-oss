#!/usr/bin/env python3
"""
独立的增量同步子脚本 - 仅处理新增文件识别
用途：快速找出import_images中新图片而不重复audit流程
"""

import os
import sys
import subprocess
from pathlib import Path
from openpyxl import Workbook

IMG_DIR = "import_images"
MEDIA_XLSX = "local_media.xlsx"
IGNORE_EXTENSIONS = {'.DS_Store', '.git', '.gitignore'}

def get_server_files():
    """获取服务端媒体文件名基名（不含扩展名）"""
    server_files = set()
    try:
        # 通过wp-cli获取所有attachment的实际文件名
        result = subprocess.run([
            'docker', 'compose', 'exec', 'wpcli',
            'wp', 'post', 'list',
            '--allow-root', '--path=/var/www/html',
            '--post_type=attachment',
            '--format=csv',
            '--fields=guid,post_title'
        ], capture_output=True, text=True)
        
        for line in result.stdout.strip().split('\n')[1:]:  # 跳过标题
            if not line.strip():
                continue
            # 提取文件名基名，匹配WordPress处理方式
            parts = line.strip().split('","')
            if len(parts) >= 2:
                guid = parts[2].strip('"') if len(parts) >= 3 else parts[0].strip('"')
                title = parts[1].strip('"')
                
                # WordPress的sanitize_title逻辑（简化版）
                base_name = os.path.splitext(os.path.basename(guid))[0].lower()
                sanitize_bases = [base_name, title.lower().strip()]
                
                for base in sanitize_bases:
                    # 替换空格和特殊字符
                    base_clean = base.replace(' ', '-').replace('_', '-')
                    server_files.add(base_clean)
        
    except Exception as e:
        print(f"⚠️  获取服务端数据失败: {e}")
        # 降级到local_media.xlsx
        try:
            from openpyxl import load_workbook
            wb = load_workbook(MEDIA_XLSX)
            ws = wb.active
            for row in ws.iter_rows(min_row=2, values_only=True):
                if len(row) >= 5:
                    filename = os.path.splitext(os.path.basename(str(row[4])))[0].lower()
                    server_files.add(filename.replace(' ', '-'))
        except:
            pass
    
    return server_files

def generate_quick_incremental():
    """生成增量文件列表，跳过审查流程"""
    import_images_path = Path(IMG_DIR)
    if not import_images_path.exists():
        print(f"❌ 导入目录不存在: {IMG_DIR}")
        return []
    
    # 获取服务端已有文件
    server_files = get_server_files()
    print(f"🔍 服务端已发现: {len(server_files)}个文件基名")
    
    # 识别本地待导入文件
    img_exts = {'.jpg', '.jpeg', '.png', '.gif', '.webp', '.bmp', '.tiff'}
    new_files = []
    
    for file_path in import_images_path.iterdir():
        if file_path.is_file() and file_path.suffix.lower() in img_exts:
            # WordPress风格的文件基名处理
            base_name = file_path.stem.lower().replace(' ', '-')
            
            if base_name not in server_files:
                new_files.append(file_path.name)
            else:
                print(f"   ⏭️  跳过已存在: {file_path.name}")
    
    return new_files

def main():
    """主流程：快速识别新增文件"""
    print("🔍 增量文件识别器")
    print("="*30)
    
    # 快速计数
    try:
        cont_files = len([f for f in Path(IMG_DIR).iterdir() 
                         if f.is_file() and f.suffix.lower() in {'.jpg','.jpeg','.png','.gif','.webp'}])
    except:
        cont_files = 0
    
    if cont_files == 0:
        print("❌ 无新图片待导入")
        return 1
    
    print(f"📁 检测到: {cont_files}个文件在{IMG_DIR}/")
    
    new_files = generate_quick_incremental()
    
    if not new_files:
        print("🟢 所有文件已同步，无新增")
        return 0
    
    # 生成简化的增量列表
    if new_files:
        wb = Workbook()
        ws = wb.active
        ws.title = "增量导入"
        ws.append(['filename', 'action', 'title', 'caption', 'alt'])
        
        for name in new_files:
            ws.append([name, '新增', name, '', ''])
        
        output_file = "quick_incremental.xlsx"
        wb.save(output_file)
        
        print(f"🆕 发现 {len(new_files)} 个新文件需要导入")
        print(f"📋 已生成: {output_file}")
        print("💡 现在请运行 ./bin/import_media_final.py 完成导入")
        
    return 0

if __name__ == '__main__':
    sys.exit(main())