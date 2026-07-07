import { useState } from 'react';
import { SortableContext, verticalListSortingStrategy } from '@dnd-kit/sortable';
import { useDroppable } from '@dnd-kit/core';
import TaskCard from './TaskCard.jsx';
import { quickCreateTask, renameColumn, deleteColumn } from './api.js';

export default function Column({ column, project, employees, contentTypes, isAdminOrManager, onOpenTask, onTaskCreated, onColumnRenamed, onColumnDeleted, onApprovalToggled }) {
    const [showForm, setShowForm] = useState(false);
    const [title, setTitle] = useState('');
    const [employeeId, setEmployeeId] = useState(employees[0]?.id ?? '');
    const [contentTypeId, setContentTypeId] = useState(contentTypes[0]?.id ?? '');
    const [editingTitle, setEditingTitle] = useState(false);
    const [columnTitle, setColumnTitle] = useState(column.title);
    const { setNodeRef } = useDroppable({ id: `column-${column.id}`, data: { columnId: column.id } });

    async function handleCreate(e) {
        e.preventDefault();
        const response = await quickCreateTask({
            project_id: project.id,
            column_id: column.id,
            title,
            employee_id: employeeId,
            content_type_id: contentTypeId,
        });
        onTaskCreated(column.id, response.data.data.task);
        setTitle('');
        setShowForm(false);
    }

    async function handleRename(e) {
        e.preventDefault();
        const response = await renameColumn(column.id, columnTitle);
        onColumnRenamed(column.id, response.data.data.column.title);
        setEditingTitle(false);
    }

    async function handleDelete() {
        if (column.tasks.length > 0) {
            alert('Só é possível apagar colunas vazias.');
            return;
        }
        if (!confirm(`Apagar a coluna "${column.title}"?`)) return;
        await deleteColumn(column.id);
        onColumnDeleted(column.id);
    }

    return (
        <div className="bg-brand-beige rounded-lg p-3 w-72 flex-shrink-0">
            <div className="flex items-center justify-between mb-2">
                {editingTitle ? (
                    <form onSubmit={handleRename} className="flex-1">
                        <input
                            className="w-full text-sm font-display rounded border-gray-300"
                            value={columnTitle}
                            onChange={(e) => setColumnTitle(e.target.value)}
                            onBlur={handleRename}
                            autoFocus
                        />
                    </form>
                ) : (
                    <h3
                        className={`font-display text-sm ${isAdminOrManager ? 'cursor-pointer' : ''}`}
                        onClick={() => isAdminOrManager && setEditingTitle(true)}
                    >
                        {column.title}
                    </h3>
                )}
                {isAdminOrManager && (
                    <button onClick={handleDelete} className="text-xs text-red-500" title="Apagar coluna">×</button>
                )}
            </div>

            <SortableContext items={column.tasks.map((t) => t.id)} strategy={verticalListSortingStrategy}>
                <div ref={setNodeRef}>
                    {column.tasks.map((task) => (
                        <TaskCard key={task.id} task={task} onOpen={onOpenTask} onApprovalToggled={onApprovalToggled} />
                    ))}
                </div>
            </SortableContext>

            {showForm ? (
                <form onSubmit={handleCreate} className="mt-2 space-y-1">
                    <input
                        className="w-full text-sm rounded border-gray-300"
                        placeholder="Título da tarefa"
                        value={title}
                        onChange={(e) => setTitle(e.target.value)}
                        required
                    />
                    <select className="w-full text-sm rounded border-gray-300" value={employeeId} onChange={(e) => setEmployeeId(e.target.value)}>
                        {employees.map((emp) => (
                            <option key={emp.id} value={emp.id}>{emp.name}</option>
                        ))}
                    </select>
                    <select className="w-full text-sm rounded border-gray-300" value={contentTypeId} onChange={(e) => setContentTypeId(e.target.value)}>
                        {contentTypes.map((ct) => (
                            <option key={ct.id} value={ct.id}>{ct.name}</option>
                        ))}
                    </select>
                    <button type="submit" className="text-xs text-brand-purple font-semibold">Adicionar</button>
                </form>
            ) : (
                <button onClick={() => setShowForm(true)} className="text-xs text-gray-500 mt-2">+ nova tarefa</button>
            )}
        </div>
    );
}
