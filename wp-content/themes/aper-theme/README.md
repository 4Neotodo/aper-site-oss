# Aper 主题使用指南

这是一个专为摄影网站设计的WordPress主题，风格类似于Samalive，具有干净的黑色背景和现代的画廊布局。

## 特点

- 响应式设计，适应各种设备尺寸
- 现代黑色背景设计
- 类Samalive的图片和视频展示
- 支持PhotoSwipe图片查看器
- 支持视频展示
- 多种页面模板

## 安装指南

1. 将整个 `aper-theme` 文件夹上传到您的WordPress站点的 `wp-content/themes/` 目录中
2. 在WordPress管理后台，进入"外观" > "主题"，启用"Aper Theme"
3. 确保已安装并激活Advanced Custom Fields (ACF) Pro插件

## 内容设置

### 主题设置

在管理后台，您将看到"主题设置"菜单项，在这里可以设置:

- **首页特色内容**：添加首页上显示的大图内容，每个项目包含图片、标题和可选链接

### 创建相册

1. 在管理后台，点击"相册" > "添加新相册"
2. 设置相册标题
3. 添加特色图像（将显示在分类页面上）
4. 在相册内容部分：
   - 添加相册描述（可选）
   - 在"图片"部分上传相册图片
   - 在"视频"部分添加视频链接（如果有）
5. 在右侧边栏，为相册选择一个区域分类（如"中国"、"欧洲"、"亚洲"、"Life"或"CO-WITH AI"）
6. 发布相册

### 创建区域页面

1. 创建一个新页面
2. 页面模板选择"区域页面模板"
3. 在"区域设置"中，选择相应的区域分类
4. 发布页面

### 设置导航菜单

导航菜单已在主题中固定配置，无需单独设置。确保创建了以下页面：

- "Into China" (URL路径: /into-china/)
- "Into Europe" (URL路径: /into-europe/)
- "Into Asia" (URL路径: /into-asia/)
- "Life" (URL路径: /life/)
- "CO-WITH AI" (URL路径: /co-with-ai/)
- "Calendar" (URL路径: /calendar/)

### 日历页面设置

1. 创建一个新页面，标题为"Calendar"
2. 页面模板选择"Calendar页面模板"
3. 在"日历活动"部分添加活动内容
4. 发布页面

## 自定义主题

如需自定义主题外观，可编辑以下文件：

- `style.css` - 主样式表
- `header.php` - 页头和导航
- `footer.php` - 页脚和社交媒体链接
- 其他模板文件，如 `single-album.php`、`taxonomy-region.php` 等

## 注意事项

- 请确保上传高质量的图片，推荐尺寸为1200x800像素或更高
- 视频格式应为常见的网络兼容格式，如MP4
- 占位图像路径为：`wp-content/themes/aper-theme/images/placeholder.jpg`

## 支持与反馈

如有任何问题或需要支持，请联系主题开发者。 