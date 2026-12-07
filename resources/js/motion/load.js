let loading;

export const loadMotion = () => {
    if (!loading) {
        loading = import('motion').catch((error) => {
            loading = null;
            throw error;
        });
    }

    return loading;
};
