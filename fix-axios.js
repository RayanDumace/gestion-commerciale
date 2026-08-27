const fs = require('fs');
const path = require('path');

function getAllFiles(dirPath, arrayOfFiles = []) {
    const files = fs.readdirSync(dirPath);

    files.forEach((file) => {
        const filePath = path.join(dirPath, file);
        if (fs.statSync(filePath).isDirectory()) {
            arrayOfFiles = getAllFiles(filePath, arrayOfFiles);
        } else if (file.endsWith('.vue') || file.endsWith('.js') || file.endsWith('.ts')) {
            // Exclure les fichiers qui doivent garder axios
            if (!file.includes('axios.js') && !file.includes('axios-config.js') && file !== 'app.ts') {
                arrayOfFiles.push(filePath);
            }
        }
    });

    return arrayOfFiles;
}

const files = getAllFiles('resources/js');

files.forEach((filePath) => {
    let content = fs.readFileSync(filePath, 'utf8');
    let modified = false;

    // Remplacer les imports axios par axiosInstance
    if (content.includes("import axios from 'axios'") || content.includes('import axios from "axios"')) {
        // Déterminer le chemin relatif correct
        const relativePath = path.relative(path.dirname(filePath), 'resources/js/lib/axios.js');
        let importPath = '@/lib/axios';
        
        if (relativePath.includes('components/viewsExSafe')) {
            importPath = '../../lib/axios';
        } else if (relativePath.includes('components')) {
            importPath = '../lib/axios';
        } else if (relativePath.includes('pages')) {
            importPath = '../lib/axios';
        } else if (relativePath.includes('composables')) {
            importPath = '../lib/axios';
        }
        
        content = content.replace(/import\s+axios\s+from\s+['"]axios['"]/g, `import axiosInstance from '${importPath}'`);
        content = content.replace(/import\s+axios\s+from\s+['"]\.\.\/lib\/axios['"]/g, `import axiosInstance from '${importPath}'`);
        content = content.replace(/import\s+axios\s+from\s+['"]\.\.\/\.\.\/lib\/axios['"]/g, `import axiosInstance from '${importPath}'`);
        content = content.replace(/import\s+axios\s+from\s+['"]\.\.\/\.\.\/\.\.\/lib\/axios['"]/g, `import axiosInstance from '${importPath}'`);
        modified = true;
    }

    // Remplacer tous les appels axios. par axiosInstance.
    if (content.includes('axios.')) {
        content = content.replace(/\baxios\./g, 'axiosInstance.');
        modified = true;
    }

    if (modified) {
        fs.writeFileSync(filePath, content, 'utf8');
        console.log(`✓ Corrigé: ${filePath}`);
    }
});

console.log('Terminé !');

