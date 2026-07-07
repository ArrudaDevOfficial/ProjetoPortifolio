export default function TaskCardPreview({ task, isStandalone }) {
    const isApproved = task.client_approval_status === 'Aprovado';

    return (
        <div className="bg-white rounded-lg shadow-2xl p-3 w-64 -rotate-3 scale-[1.04] cursor-grabbing">
            <div className="flex items-start justify-between gap-2">
                <p className="font-semibold text-sm text-gray-800">{task.title}</p>
                {!isStandalone && (
                    <span className={`text-xs px-2 py-0.5 rounded-full whitespace-nowrap ${isApproved ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500'}`}>
                        {isApproved ? '✓ Aprovado' : 'Aprovar'}
                    </span>
                )}
            </div>
            <p className="text-xs text-gray-500 mt-1">{task.employee.name}</p>
            <p className="text-xs text-gray-400 mt-1">{task.checklist_done}/{task.checklist_total} itens</p>
        </div>
    );
}
