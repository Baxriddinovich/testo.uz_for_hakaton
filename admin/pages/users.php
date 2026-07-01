<!-- Foydalanuvchilar sahifasi kontenti -->
<div class="flex justify-between items-center mb-6">
    <div></div>
    <button onclick="openModal('addUserModal')"
        class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-lg shadow transition flex items-center gap-2">
        <i class="fas fa-plus"></i> Yangi qo'shish
    </button>
</div>

<div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead class="bg-slate-50 text-slate-600 uppercase text-xs font-semibold">
                <tr>
                    <th class="px-6 py-4">Ism</th>
                    <th class="px-6 py-4">Login</th>
                    <th class="px-6 py-4">Rol</th>
                    <th class="px-6 py-4">Amallar</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($pdo->query("SELECT * FROM users ORDER BY id DESC") as $u): ?>
                    <tr class="hover:bg-slate-50 transition">
                        <td class="px-6 py-4 font-medium text-slate-800"><?= htmlspecialchars($u['name']) ?></td>
                        <td class="px-6 py-4"><span class="bg-slate-100 text-slate-600 px-2 py-1 rounded text-xs"><?= htmlspecialchars($u['login']) ?></span></td>
                        <td class="px-6 py-4">
                            <?php if ($u['role'] == 'admin'): ?>
                                <span class="bg-red-100 text-red-700 text-xs px-2 py-1 rounded-full font-bold">Admin</span>
                            <?php elseif ($u['role'] == 'teacher'): ?>
                                <span class="bg-emerald-100 text-emerald-700 text-xs px-2 py-1 rounded-full font-bold">O'qituvchi</span>
                            <?php else: ?>
                                <span class="bg-blue-100 text-blue-700 text-xs px-2 py-1 rounded-full font-bold">Talaba</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4">
                            <button onclick="editUser(<?= htmlspecialchars(json_encode($u)) ?>)" class="text-amber-500 hover:text-amber-600 bg-amber-50 hover:bg-amber-100 p-2 rounded-md transition mr-2"><i class="fas fa-edit"></i></button>
                            <button onclick="deleteItem('?page=users&delete_user=<?= $u['id'] ?>', 'Foydalanuvchi')" class="text-red-500 hover:text-red-600 bg-red-50 hover:bg-red-100 p-2 rounded-md transition"><i class="fas fa-trash"></i></button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODALLAR SHU YERDA TURISHI MUMKIN YOKI ASOSIY FAYLDA -->