import ExpenseIndex from './ExpenseIndex';
export default function General(props: any) {
    return <ExpenseIndex {...props} type="general" titleKey="expenses.general" />;
}
