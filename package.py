import os
import zipfile

def zip_project(output_filename, source_dir):
    # Dirs to completely exclude (prune)
    exclude_dirs = {
        'node_modules', '.git', '.idea', '.vscode', '__pycache__', 
        '.venv', 'dist', '.agent', '.gemini', 'artifacts',
        '.playwright-mcp'
    }
    
    # Dirs to keep but empty their content (except .gitkeep)
    clear_content_dirs = {
        os.path.normpath('backend/data'),
        os.path.normpath('backend/public/uploads'),
        os.path.normpath('backend/logs')
    }
    
    exclude_extensions = {'.pyc', '.zip'}

    with zipfile.ZipFile(output_filename, 'w', zipfile.ZIP_DEFLATED) as zipf:
        for root, dirs, files in os.walk(source_dir):
            # Modify dirs in-place to skip excluded directories
            dirs[:] = [d for d in dirs if d not in exclude_dirs]
            
            # Use relative path for checks
            rel_root = os.path.relpath(root, source_dir)
            
            # Explicitly add directory entries (important for empty dirs)
            if rel_root != '.':
                zipf.write(root, rel_root)
            
            for file in files:
                if file == output_filename:
                    continue
                if any(file.endswith(ext) for ext in exclude_extensions):
                    continue
                
                # Check if file is inside a "clear content" dir
                is_data_file = False
                for clear_dir in clear_content_dirs:
                    if rel_root == clear_dir or rel_root.startswith(clear_dir + os.sep):
                        if file != '.gitkeep':
                            is_data_file = True
                        break
                
                if is_data_file:
                    continue
                
                file_path = os.path.join(root, file)
                arcname = os.path.relpath(file_path, source_dir)
                zipf.write(file_path, arcname)
                print(f"Adding {arcname}")

if __name__ == '__main__':
    zip_project('label-921.zip', '.')
    print("Packaging complete: label-921.zip")
