# Aper Site Classic

较早一代摄影作品展示框架：基于 WordPress 的父主题和子主题，提供首页作品轮播、相册管理、地域/分类浏览与全屏图片查看。初始独立版本：0.1.0；主题内部版本用于兼容性，不强制与仓库版本相同。

## 包含内容

- `wp-content/themes/aper-theme`：父主题、相册归档、首页和分类模板。
- `wp-content/themes/thicklife-child`：相册交互、轮播和全屏增强子主题。
- `bin/`：媒体登记导出、Excel 审核、增量媒体规划、受控本地导入以及本地文件同步。
- `compose.yml`：独立本地测试站（没有真实数据库、云账户、站点或 SSH 配置）；合成占位图与样例轮播。

## 本地试用

需要 Docker Compose v2。此示例默认绑定 `127.0.0.1:18081`，请确保端口空闲。

```powershell
Copy-Item .env.example .env
docker compose up -d
docker compose --profile tools up -d wpcli
```

浏览器访问 `http://127.0.0.1:18081`，完成 WordPress 安装，使用不与任何真实网站相同的测试用户名和密码。通过后台启用父主题 Aper Theme 或子主题 Thicklife Child。若需要高级自定义字段、相册元数据，可从 WordPress 官方插件目录安装 Advanced Custom Fields 与 Meta Box 的合适版本，并根据实际功能和许可配置，自定义字段选项页可能需要相应付费插件。将自己的测试媒体添加到相册；初始图为本仓库新生成的抽象图形，不含个人摄影作品。主题目前通过 CDN 加载 Swiper 与 PhotoSwipe；离线前端需自行准备这些公开依赖。

## 媒体工具

Python 3.12+：`python -m pip install -r requirements.txt`。测试目录中的 `bin/export_media_list.docker.py` 导出本地登记表；`bin/audit_media.py` 读取测试图像/登记表，生成审核 Excel。`bin/incremental_sync.py` 生成增量计划。旧版的本地导入与增量同步脚本在默认状态下拒绝运行；仅在独立的演示 Compose 工作区设置 `APER_OSS_ENABLE_LOCAL_IMPORT=1` 并明确核实输入、动作和备份后，才可运行 `bin/import_media_final.py` 或 `bin/incremental_sync_v2.py`。这些历史工具可能写入测试数据库，不能用于任何正在运行的生产站。

本仓库**不提供历史生产服务器的一键 SSH 同步、增量上传和数据库覆盖脚本**。通用本地同步工具默认只建立复制计划：

```powershell
python bin/sync_files.py <source-dir> <empty-or-test-target-dir>
# 核对计划后才加 --apply；不会删除文件或覆盖内容不同的文件。
```

需要迁移到其他环境时，选择自己的独立媒体存储和 WordPress 备份工具；不要使用实际业务数据试运行。停测试站用 `docker compose down`（不删除数据卷）。

## 作者与许可

by Aper。WordPress、MariaDB、WP-CLI、Swiper、PhotoSwipe、ACF、Meta Box 等均为独立第三方项目，适用各自许可；此仓库不打包其完整发行版。站点装修、作品内容、图片与音乐的权利互相独立。用户应仅发布自己有权使用的作品。旧主题的具体开源许可需项目维护者确认，并与 WordPress 许可兼容；在明确许可前不应将构建候选用于再分发。
